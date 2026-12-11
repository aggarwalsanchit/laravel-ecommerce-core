<?php
namespace App\Services;

use App\Models\{Category,Color,Size,ProductVariant};
use Illuminate\Http\Request;

final class StorefrontSearch
{
    /** Search is always added to the caller's existing storefrontVisible() query. */
    public static function filter($query,string $term,array $facets=[]): array
    {
        $term=trim($term);
        if($term==='')return [];
        $intent=StorefrontSearchIntent::parse($term,Color::active()->get(['id','name']),Size::where('status',true)->where('approval_status','approved')->get(['id','name','code']));
        // Explicit sidebar filters and natural language constraints must hold on ONE variant.
        $intent['facetColors']=array_map('intval',$facets['colors']??[]);
        $intent['facetSizes']=array_map('intval',$facets['sizes']??[]);
        if(isset($facets['min']))$intent['min']=max($intent['min']??0,(float)$facets['min']);
        if(isset($facets['max']))$intent['max']=min($intent['max']??999999999,(float)$facets['max']);
        $stocks=array_values(array_unique(array_merge($facets['stock']??[],empty($facets['availability'])?[]:[$facets['availability']])));
        if(count($stocks)===1){if($intent['stock']!==null&&$intent['stock']!==$stocks[0])$intent['invalid']=true;$intent['stock']=$stocks[0];}
        if($intent['min']!==null&&$intent['max']!==null&&$intent['min']>$intent['max'])$intent['invalid']=true;
        if($intent['invalid']){$query->whereRaw('1=0');return $intent;}
        $tree=$intent['tokens']?Category::active()->get(['id','name','parent_id'])->keyBy('id'):collect();
        foreach($intent['tokens'] as $token){
            $words=StorefrontSearchIntent::words($token);
            $gender=in_array($token,['men','mens','male','gents','women','womens','woman','ladies','lady','female','kid','kids','children','child'],true);
            $categoryIds=[];
            foreach($tree as $category){$cursor=$category;$seen=[];while($cursor&&!isset($seen[$cursor->id])){$seen[$cursor->id]=true;$name=StorefrontSearchIntent::normalize($cursor->name);foreach($words as $word){if($gender?str_contains(' '.$name.' ',' '.$word.' '):str_contains($name,$word)){$categoryIds[]=(int)$category->id;break 2;}}$cursor=$tree->get($cursor->parent_id);}}
            $query->where(function($q)use($words,$categoryIds,$gender){
                self::text($q,'products.name',$words,$gender);
                if(!$gender){$q->orWhere(fn($b)=>self::text($b,'products.sku',$words));$q->orWhere(fn($b)=>self::text($b,'products.short_description',$words));$q->orWhere(fn($b)=>self::text($b,'products.description',$words));$q->orWhereHas('brand',fn($b)=>$b->where('status',true)->where(fn($x)=>self::text($x,'brands.name',$words)));$q->orWhereHas('variants',fn($v)=>self::text($v,'product_variants.sku',$words));}
                if($categoryIds){$q->orWhereIn('products.primary_category_id',$categoryIds)->orWhereHas('categories',fn($c)=>$c->whereIn('categories.id',$categoryIds));}
                $q->orWhereHas('attributeValues',function($a)use($words,$gender){
                    $a->whereHas('attribute',fn($at)=>$at->where('status',true)->where('approval_status','approved')->where(fn($f)=>$f->where('is_searchable',true)->orWhere('show_on_product_page',true)))
                      ->where(function($v)use($words,$gender){$v->where(fn($t)=>$t->whereNull('attribute_value_id')->where(fn($x)=>self::text($x,'product_attribute_values.value',$words,$gender)))->orWhereHas('attributeValue',fn($av)=>$av->where('status',true)->where(fn($x)=>$x->where(fn($l)=>self::text($l,'attribute_values.value',$words,$gender))->orWhere(fn($l)=>self::text($l,'attribute_values.label',$words,$gender))));});
                });
            });
        }
        if(self::hasVariantConditions($intent)){
            $query->where(function($q)use($intent){
                $q->whereHas('variants',fn($v)=>self::variantConditions($v,$intent));
                // A simple product has no size/variant association; its title can describe a color.
                if(!$intent['sizeTerms']&&!$intent['facetSizes']&&!$intent['facetColors'])$q->orWhere(function($p)use($intent){
                    $p->whereDoesntHave('variants');
                    if($intent['colorTerms'])$p->where(fn($c)=>self::text($c,'products.name',$intent['colorTerms'],true));
                    self::priceConditions($p,$intent,false);
                    if($intent['stock']!==null){$available=fn($s)=>$s->where('products.stock_status','instock')->where(fn($t)=>$t->where('products.track_stock',false)->orWhereRaw('products.stock_quantity > COALESCE((SELECT SUM(r.quantity) FROM checkout_stock_reservations r WHERE r.product_id=products.id AND r.variant_key=0),0)'));if($intent['stock']==='in')$p->where($available);else $p->whereNot($available);}
                });
            });
        }
        return $intent;
    }
    private static function pattern(string $word): string
    {return '%'.str_replace(['!','%','_'],['!!','!%','!_'],$word).'%';}
    /** Fixed internal column names only. LIKE patterns are bound and escaped. */
    private static function text($query,string $column,array $words,bool $whole=false): void
    {
        $field='LOWER('.$column.')';
        if($whole)foreach(['-',"'",'/',',','.','(',')'] as $punct){$literal=str_replace("'","''",$punct);$field="REPLACE($field, '$literal', ' ')";}
        $query->where(function($b)use($field,$words,$whole){foreach($words as $word){
            if(!$whole){$b->orWhereRaw("$field LIKE ? ESCAPE '!'",[self::pattern($word)]);continue;}
            $b->orWhereRaw("$field = ?",[$word])->orWhereRaw("$field LIKE ? ESCAPE '!'",[$word.' %'])->orWhereRaw("$field LIKE ? ESCAPE '!'",['% '.$word])->orWhereRaw("$field LIKE ? ESCAPE '!'",['% '.$word.' %']);
        }});
    }
    private static function hasVariantConditions(array $i): bool
    {return (bool)($i['colorTerms']||$i['sizeTerms']||$i['facetColors']||$i['facetSizes']||$i['min']!==null||$i['max']!==null||$i['stock']!==null);}
    private static function variantAvailableSql(): string
    {return "(product_variants.stock_status='instock' AND product_variants.stock_quantity > COALESCE((SELECT SUM(r.quantity) FROM checkout_stock_reservations r WHERE r.product_id=product_variants.product_id AND r.variant_key=product_variants.id),0))";}
    private static function variantConditions($v,array $i): void
    {
        foreach([['colorTerms','colorIds','facetColors','color','colors'],['sizeTerms','sizeIds','facetSizes','size','sizes']] as [$terms,$ids,$facet,$relation,$table]){
            if($i[$terms]||$i[$facet])$v->whereHas($relation,function($r)use($i,$terms,$ids,$facet,$table){$r->where($table.'.status',true)->where($table.'.approval_status','approved');if($i[$terms])$r->whereIn($table.'.id',$i[$ids]);if($i[$facet])$r->whereIn($table.'.id',$i[$facet]);});
        }
        self::priceConditions($v,$i,true);
        if($i['stock']!==null)$v->whereRaw(($i['stock']==='out'?'NOT ':'').self::variantAvailableSql());
    }
    /** Quantity ONE, including applicable tier, same formula as CheckoutPricingService. */
    private static function priceConditions($q,array $i,bool $variant):void
    {
        if($i['min']===null&&$i['max']===null)return;
        $base=$variant?'product_variants.price':'products.price';$product=$variant?'product_variants.product_id':'products.id';$link=$variant?'t.variant_id=product_variants.id':'t.variant_id IS NULL';
        $tier="(SELECT t.price FROM product_tier_prices t WHERE t.product_id=$product AND $link AND t.min_quantity<=1 AND (t.max_quantity IS NULL OR t.max_quantity>=1) ORDER BY t.min_quantity DESC,t.id ASC LIMIT 1)";
        $price="(CASE WHEN $tier < $base THEN $tier ELSE $base END)";
        if($i['min']!==null)$q->whereRaw("$price >= CAST(? AS DECIMAL(12,2))",[$i['min']]);
        if($i['max']!==null)$q->whereRaw("$price <= CAST(? AS DECIMAL(12,2))",[$i['max']]);
    }
    /** Choose a matching variant per product, preferring available variants; links open that variant. */
    public static function matchingVariants(iterable $products,array $intent): array
    {
        if(!$intent||$intent['invalid']||!self::hasVariantConditions($intent))return [];
        $ids=collect($products)->pluck('id')->all();if(!$ids)return [];
        $variants=ProductVariant::query()->whereIn('product_id',$ids);self::variantConditions($variants,$intent);
        return $variants->orderByRaw('CASE WHEN '.self::variantAvailableSql().' THEN 0 ELSE 1 END')->orderBy('sort_order')->orderBy('id')->get(['id','product_id'])->groupBy('product_id')->map(fn($rows)=>(int)$rows->first()->id)->all();
    }
    public static function rank($query,string $term,array $intent):void
    {
        if(trim($term)===''||!$intent||$intent['invalid'])return;
        $raw=strtolower(trim($term));$phrase=implode(' ',$intent['tokens']);
        $query->orderByRaw('CASE WHEN LOWER(products.sku)=? OR LOWER(products.name)=? THEN 0 WHEN LOWER(products.name) LIKE ? ESCAPE \'!\' THEN 1 ELSE 2 END',[$raw,$raw,self::pattern($phrase!==''?$phrase:$raw)]);
    }
    public static function remember(Request $request,string $term):void
    {
        $term=trim($term);if($term==='')return;
        $history=array_values(array_filter((array)$request->session()->get('sf_search_history',[]),fn($s)=>is_string($s)&&$s!==$term));
        array_unshift($history,$term);$request->session()->put('sf_search_history',array_slice($history,0,6));
    }
}
