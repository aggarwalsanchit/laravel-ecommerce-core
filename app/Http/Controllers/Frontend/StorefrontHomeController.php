<?php
namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\{HomepageFeatures, HomepageSections, StorefrontLayouts};
use App\Models\Category;

class StorefrontHomeController extends Controller
{
    public function index(StorefrontLayouts $layouts, HomepageSections $legacy, HomepageFeatures $featured, HomeController $home)
    {
        $catalog = $layouts->catalog();
        if (!$layouts->available($catalog)) return redirect()->route('frontend.home');
        $configuration = $layouts->current($catalog,$legacy);
        return $this->renderConfiguration($configuration,$featured,$home);
    }

    public function renderConfiguration(array $configuration, HomepageFeatures $featured, HomeController $home, bool $draftPreview = false)
    {
        $sections = collect($configuration['sections'])->filter(fn($s)=>$s['enabled'])->values();
        // Each content type is queried once, even when displayed in several layouts.
        $queries = $sections->reject(fn($s)=>isset($s['collection']) || !empty($s['selected_ids']))->groupBy('section_key')->map(fn($rows,$key)=>(object)['section_key'=>$key,'item_limit'=>$rows->max('item_limit')]);
        $special=array_merge(StorefrontLayouts::GROUP_KEYS,['instagram','compact_products','interactive_lookbook','lookbook_collection','newsletter_banner']);
        $data = $home->sectionData($queries->except($special),$featured,false);
        if ($queries->has('instagram')) {
            $limit=max(1,min(24,(int)$queries['instagram']->item_limit));
            $gallery=$featured->selected('products',24)->filter(fn($p)=>!empty($p->storefront_image))->take($limit)->values();
            if ($gallery->count()<$limit) {
                $recent=\App\Models\Product::storefrontVisible()->whereNotIn('id',$gallery->pluck('id')->all())
                    ->whereHas('images',fn($q)=>$q->whereNotNull('image')->where('image','!=',''))
                    ->with(['mainImage','images'])->latest('products.id')->limit($limit-$gallery->count())->get();
                $gallery=$gallery->concat($recent)->filter(fn($p)=>!empty($p->storefront_image))->values();
            }
            $data['instagram']=$gallery;
        }
        if ($queries->has('discounted')) {
            $data['discounted']=\App\Models\Product::storefrontVisible()->with(['shop','mainImage','images'])->withApprovedRatingSummary()->where(function($q){
                $q->where(fn($simple)=>$simple->whereDoesntHave('variants')->whereColumn('products.compare_price','>','products.price')->where('products.price','>',0))
                  ->orWhereHas('variants',fn($variant)=>$variant->whereColumn('compare_price','>','price')->where('price','>',0)->where('stock_status','instock')->where('stock_quantity','>',0));
            })->latest('products.id')->limit(max(1,min(24,$queries['discounted']->item_limit)))->get();
        }
        $collections=app(\App\Services\StorefrontCollectionQuery::class);
        $sectionData=[];$allProducts=collect($data)->except(['instagram','banners','categories','brands','shops'])->flatMap(fn($items)=>collect($items)->all());
        foreach ($sections as $i=>$section) {
            $key=$section['section_key'];$items=collect();$groups=collect();$banner=null;
            if (in_array($key,StorefrontLayouts::GROUP_KEYS,true)) {
                $groups=collect($section['tabs']??[])->map(fn($tab)=>array_merge($tab,['items'=>$collections->products($tab,$key==='multi_collections'?min(4,(int)$tab['limit']):(int)$tab['limit']),'url'=>$collections->link($tab)]))->filter(fn($tab)=>$tab['items']->isNotEmpty())->values();
                $items=$groups->flatMap(fn($tab)=>$tab['items'])->unique('id')->values();
            } elseif (in_array($key,StorefrontLayouts::PRODUCT_KEYS,true) && (isset($section['collection']) || in_array($key,['compact_products','interactive_lookbook','lookbook_collection'],true))) {
                $items=$collections->products($section['collection']??['source'=>'all'],($key==='lookbook_collection'?min(3,(int)$section['item_limit']):(int)$section['item_limit']));
            } elseif ($key === 'categories') {
                $query = Category::active();
                $level = (string)($section['category_level'] ?? (!empty($section['selected_ids'])?'all':'0'));
                if ($level === '0') $query->whereNull('parent_id');
                elseif ($level !== 'all') $query->where('level',(int)$level);
                $ids = array_values(array_unique(array_map('intval',$section['selected_ids']??[])));
                if ($ids) $query->whereIn('id',$ids);
                $limit = max(1,min($section['variant']==='category_promo_tiles'?3:24,(int)$section['item_limit']));
                $items = $query->orderBy('order')->orderBy('name')->limit($limit)->get();
            } elseif (!empty($section['selected_ids']) && in_array($key,StorefrontLayouts::DIRECTORY_KEYS,true)) {
                $items=$collections->directory($key,$section['selected_ids'],(int)$section['item_limit']);
            } else $items=collect($data[$key]??[])->take($section['item_limit']);
            if (in_array($key,['interactive_lookbook','lookbook_collection'],true)) $banner=$collections->banner((int)($section['banner_id']??0));
            if (in_array($key,array_merge(StorefrontLayouts::PRODUCT_KEYS,StorefrontLayouts::GROUP_KEYS),true)) $allProducts=$allProducts->concat($items);
            $sectionData[$i]=compact('items','groups','banner');
        }
        $sfCards=app(\App\Services\StorefrontCardData::class)->forProducts($allProducts->unique('id'));
        $navigationCategories = Category::active()->whereNull('parent_id')->orderBy('name')->limit(20)->get(['id','name']);
        return response()->view('storefront.home',compact('configuration','sections','data','navigationCategories','draftPreview','sfCards','sectionData'))->header('X-Robots-Tag',\App\Services\StorefrontSeo::robots($draftPreview));
    }
}
