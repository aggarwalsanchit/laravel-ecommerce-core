<?php
namespace App\Services;

/** Small deterministic English shopping-query parser. No external AI or customer data sharing. */
final class StorefrontSearchIntent
{
    private const SIZE_ALIASES = [
        'xxs'=>['xxs','2xs','extra extra small'], 'xs'=>['xs','extra small'],
        's'=>['s','small'], 'm'=>['m','medium'], 'l'=>['l','large'],
        'xl'=>['xl','extra large'], 'xxl'=>['xxl','2xl','extra extra large'],
        'xxxl'=>['xxxl','3xl'], 'xxxxl'=>['xxxxl','4xl'], '5xl'=>['5xl','xxxxxl'],
        '6xl'=>['6xl','xxxxxxl'], 'free size'=>['free size','one size','onesize'],
    ];
    private const COLOR_ALIASES = [
        'blue'=>['blue','navy','indigo','cobalt','azure','cerulean','sapphire'],
        'red'=>['red','scarlet','crimson','burgundy','maroon'],
        'green'=>['green','olive','emerald','mint','sage'],
        'pink'=>['pink','rose','fuchsia','magenta'],
        'brown'=>['brown','tan','chocolate','camel'],
        'grey'=>['grey','gray','charcoal'], 'gray'=>['grey','gray','charcoal'],
        'white'=>['white','off white','ivory','cream'],
        'purple'=>['purple','violet','lavender','lilac'],
        'black'=>['black'], 'yellow'=>['yellow','mustard'], 'orange'=>['orange'],
        'beige'=>['beige'], 'gold'=>['gold','golden'], 'silver'=>['silver'],
        'teal'=>['teal'], 'navy'=>['navy','navy blue'], 'maroon'=>['maroon'],
    ];
    private const STOP = ['show','me','find','i','am','im','want','need','looking','look','search','please','can','you','could','would','like','to','buy','shop','shopping','get','give','some','a','an','the','for','in','of','with','and','or','is','are','that','which','have','has','available','colour','color','size','priced','price','cost','rs','inr','rupee','rupees','my','suitable','wearing','will','all','products','product','items','item'];

    public static function normalize(string $value): string
    {
        $value = strtolower(str_replace(['’','‘','–','—'], ["'","'",'-','-'], $value));
        $value = preg_replace('/\b(women|men|girl|boy)\x27s\b/u', '$1', $value) ?? $value;
        return trim(preg_replace('/[^\pL\pN]+/u', ' ', $value) ?? '');
    }
    private static function contains(string $text,string $phrase): bool
    { return $phrase!=='' && str_contains(' '.$text.' ', ' '.$phrase.' '); }
    private static function remove(string $text,string $phrase): string
    { return trim(preg_replace('/(?<![\pL\pN])'.preg_quote($phrase,'/').'(?![\pL\pN])/u',' ',$text) ?? $text); }
    private static function sizeKey(string $name): string
    {
        $name=self::normalize($name);
        foreach(self::SIZE_ALIASES as $key=>$aliases) if(in_array($name,$aliases,true))return $key;
        return $name;
    }
    private static function amount(string $value): float
    {
        $value=strtolower(str_replace([',',' '],'',$value));
        return min(999999999, (float)$value*(str_ends_with($value,'k')?1000:1));
    }
    public static function parse(string $term, iterable $colors=[], iterable $sizes=[]): array
    {
        $raw=trim(strtolower(str_replace(['’','–','—'],["'",'-','-'],$term)));
        $raw=str_replace(["i'm","i'd","i'll"],['i am','i would','i will'],$raw);
        $min=null; $max=null; $invalid=false;
        $amount='(?:₹|rs\.?|inr)?\s*(\d[\d,]*(?:\.\d{1,2})?\s*k?)';
        $raw=preg_replace_callback('/\b(?:between|from)\s+'.$amount.'\s*(?:and|to|-)\s*'.$amount.'(?![\pL\pN])/iu',function($m)use(&$min,&$max){$min=max($min??0,self::amount($m[1]));$max=min($max??999999999,self::amount($m[2]));return ' ';},$raw)??$raw;
        $raw=preg_replace_callback('/\b(under|below|less than|up to|upto|at most|within|maximum|max|over|above|more than|at least|minimum|min)\s+(?:a\s+budget\s+of\s+)?'.$amount.'(?![\pL\pN])/iu',function($m)use(&$min,&$max){$n=self::amount($m[2]);if(in_array(strtolower($m[1]),['over','above','more than','at least','minimum','min'],true))$min=max($min??0,$n+(in_array(strtolower($m[1]),['over','above','more than'],true)?0.01:0));else $max=min($max??999999999,$n-(in_array(strtolower($m[1]),['under','below','less than'],true)?0.01:0));return ' ';},$raw)??$raw;
        $raw=preg_replace_callback('/\b(?:budget(?:\s+of)?)\s+'.$amount.'(?![\pL\pN])/iu',function($m)use(&$max){$max=min($max??999999999,self::amount($m[1]));return ' ';},$raw)??$raw;
        $text=self::normalize($raw);
        $sizeTerms=[]; $colorTerms=[];
        // Explicit numeric/custom sizes; never interpret ordinary numbers as sizes.
        $sizeNames=[];
        foreach($sizes as $row)foreach([(string)($row['name']??''),(string)($row['code']??'')] as $name){$name=self::normalize($name);if($name!=='')$sizeNames[$name]=self::sizeKey($name);}
        $explicitNames=array_unique(array_merge(array_keys($sizeNames),array_merge(...array_values(self::SIZE_ALIASES))));
        usort($explicitNames,fn($a,$b)=>strlen($b)<=>strlen($a));
        foreach($explicitNames as $name){
            foreach(['size '.$name,$name.' size'] as $phrase)if(self::contains($text,$phrase)){$sizeTerms[]=self::sizeKey($name);$text=self::remove($text,$phrase);}
        }
        $text=preg_replace_callback('/\bsize\s+(\d{1,3}|[a-z]{1,4}\d{0,2})\b/u',function($m)use(&$sizeTerms){$sizeTerms[]=self::sizeKey($m[1]);return ' ';},$text)??$text;
        // Bare standard letter sizes and multiword conventional sizes, e.g. "M jacket".
        foreach(['extra extra large','extra extra small','extra large','extra small','free size','one size','xxs','xs','s','m','l','xl','xxl','2xl','xxxl','3xl','xxxxl','4xl','5xl','6xl','medium'] as $name){if(self::contains($text,$name)){$sizeTerms[]=self::sizeKey($name);$text=self::remove($text,$name);}}
        // Prefer longest actual color name; broad family words can match navy blue etc.
        $colorNames=array_keys(self::COLOR_ALIASES);
        foreach($colors as $row){$name=self::normalize((string)($row['name']??''));if($name!=='')$colorNames[]=$name;}
        $colorNames=array_unique($colorNames);usort($colorNames,fn($a,$b)=>strlen($b)<=>strlen($a));
        foreach($colorNames as $name){if(self::contains($text,$name)){$colorTerms[]=$name;$text=self::remove($text,$name);}}
        // Explicit stock request is separate from catalog stock facets.
        $stock=null;
        foreach(['out of stock'=>'out','in stock'=>'in','ready to ship'=>'in'] as $phrase=>$value)if(self::contains($text,$phrase)){$stock=$value;$text=self::remove($text,$phrase);}
        $sizeTerms=array_values(array_unique($sizeTerms));$colorTerms=array_values(array_unique($colorTerms));
        $sizeIds=[];$colorIds=[];
        foreach($sizes as $row){foreach([(string)($row['name']??''),(string)($row['code']??'')] as $name)if(in_array(self::sizeKey($name),$sizeTerms,true)){$sizeIds[]=(int)$row['id'];break;}}
        foreach($colors as $row){$name=self::normalize((string)$row['name']);foreach($colorTerms as $termColor){foreach(self::COLOR_ALIASES[$termColor]??[$termColor] as $alias)if(self::contains($name,$alias)){$colorIds[]=(int)$row['id'];break 2;}}}
        $tokens=array_values(array_unique(array_filter(preg_split('/\s+/u',trim($text))?:[],fn($w)=>$w!==''&&!in_array($w,self::STOP,true))));
        if(count($tokens)>16)$invalid=true; // bounded SQL; never silently drop requirements
        if($min!==null&&$max!==null&&$min>$max)$invalid=true;
        if($max!==null&&$max<0)$invalid=true;
        return ['tokens'=>$tokens,'colorTerms'=>$colorTerms,'colorIds'=>array_values(array_unique($colorIds)),'sizeTerms'=>$sizeTerms,'sizeIds'=>array_values(array_unique($sizeIds)),'min'=>$min,'max'=>$max,'stock'=>$stock,'invalid'=>$invalid];
    }
    public static function words(string $token): array
    {
        $sets=[['men','mens','male','gents'],['women','womens','woman','ladies','lady','female'],['jacket','jackets'],['suit','suits'],['kurta','kurtas'],['kurti','kurtis'],['shawl','shawls'],['stole','stoles'],['scarf','scarves','scarfs'],['belt','belts'],['buckle','buckles'],['accessory','accessories'],['dress','dresses'],['trouser','trousers'],['shirt','shirts'],['jean','jeans'],['anarkali','anarkalis'],['salwar','shalwar'],['cotton','cottons'],['kid','kids','children','child']];
        foreach($sets as $set)if(in_array($token,$set,true))return $set;
        return [$token];
    }
}
