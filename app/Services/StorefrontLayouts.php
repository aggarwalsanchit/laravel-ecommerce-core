<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class StorefrontLayouts
{
    public const SECTION_TITLES = HomepageSections::DEFAULTS + ['instagram'=>'Follow Us On Instagram','tabbed_products'=>'Tabbed Product Collection','multi_collections'=>'Multi-Column Product Collections','compact_products'=>'Compact Product List Grid','interactive_lookbook'=>'Interactive Shoppable Lookbook','lookbook_collection'=>'Lookbook Banner with Product Collection','newsletter_banner'=>'Newsletter Subscription Banner'];
    public const TAB_SOURCES = ['trending'=>'Trending','bestsellers'=>'Best Seller','discounted'=>'On Sale','latest'=>'New Arrivals','products'=>'Featured Picks','subscription'=>'Subscription Products','all'=>'All Products','new_arrivals'=>'New Arrivals (Newest First)','featured'=>'Featured Products','most_ordered'=>'Most Ordered','best_value'=>'Best Value (Highest Markdown)','manual'=>'Selected Products'];
    public static function defaultTabs(): array
    {
        return [['source'=>'trending','label'=>'Trending','limit'=>8],['source'=>'bestsellers','label'=>'Best Seller','limit'=>8],['source'=>'discounted','label'=>'On Sale','limit'=>8]];
    }
    public const PRODUCT_KEYS = ['products','latest','bestsellers','discounted','subscription','compact_products','interactive_lookbook','lookbook_collection'];
    public const DIRECTORY_KEYS = ['banners','categories','brands','shops','instagram'];
    public const GROUP_KEYS = ['tabbed_products','multi_collections'];
    public const FILTER_KEYS = ['categories','brands','colors','sizes','attributes','products'];
    public static function collection(array $raw, string $default = 'all'): array
    {
        $source = $raw['source'] ?? $default;
        $out = ['source'=>is_string($source) && isset(self::TAB_SOURCES[$source]) ? $source : $default];
        foreach (self::FILTER_KEYS as $key) {
            $out[$key] = array_values(array_unique(array_filter(array_map('intval',array_slice((array)($raw[$key]??[]),0,50)),fn($id)=>$id>0)));
        }
        return $out;
    }
    private function choices(array $raw, string $prefix): array
    {
        $out = [];
        foreach ($raw as $id => $label) {
            if (is_string($id) && preg_match('/^[a-z][a-z0-9_-]{0,49}$/D', $id) && is_string($label) && View::exists($prefix.$id)) {
                $out[$id] = $label;
            }
        }
        return $out;
    }

    public function catalog(): array
    {
        $empty = ['headers'=>[], 'footers'=>[], 'sections'=>[]];
        $file = resource_path('storefront/layouts.json');
        if (!is_file($file) || !View::exists('storefront.home') || !View::exists('storefront.layouts.app')) return $empty;
        foreach (['css/styles.css','css/bootstrap.min.css','css/swiper-bundle.min.css','fonts/fonts.css','icon/icomoon/style.css','js/bootstrap.min.js','js/jquery.min.js','js/swiper-bundle.min.js','js/carousel.js','js/main-storefront.js'] as $asset) {
            if (!is_file(public_path('storefront-assets/'.$asset))) return $empty;
        }
        $raw = json_decode(file_get_contents($file), true);
        if (!is_array($raw)) return $empty;
        $catalog = $empty;
        foreach (['headers','footers'] as $kind) $catalog[$kind] = $this->choices((array)($raw[$kind] ?? []), 'storefront.'.$kind.'.');
        foreach (self::SECTION_TITLES as $key => $title) {
            $catalog['sections'][$key] = $this->choices((array)($raw['sections'][$key] ?? []), 'storefront.sections.');
        }
        return $catalog;
    }

    public function available(array $catalog): bool
    {
        return $catalog['headers'] !== [] && $catalog['footers'] !== [] && !empty(array_filter($catalog['sections'])) && Schema::hasTable('storefront_layout_settings');
    }

    public function current(array $catalog, HomepageSections $legacy): array
    {
        $saved = json_decode((string) DB::table('storefront_layout_settings')->where('id',1)->value('configuration'), true);
        $saved = is_array($saved) ? $saved : [];
        $header = $saved['header'] ?? null; $footer = $saved['footer'] ?? null;
        if (!is_string($header) || !isset($catalog['headers'][$header])) $header = array_key_first($catalog['headers']);
        if (!is_string($footer) || !isset($catalog['footers'][$footer])) $footer = array_key_first($catalog['footers']);
        $rows = $saved['sections'] ?? $legacy->all()->map(fn($s)=> (array)$s)->all();
        $sections = [];
        foreach ((array)$rows as $row) {
            if (!is_array($row)) continue;
            $key = $row['section_key'] ?? '';
            if (!is_string($key) || empty($catalog['sections'][$key])) continue;
            $variant = $row['variant'] ?? null;
            if (!is_string($variant) || !isset($catalog['sections'][$key][$variant])) $variant = array_key_first($catalog['sections'][$key]);
            $section = ['section_key'=>$key,'variant'=>$variant,'heading'=>(string)($row['heading'] ?? self::SECTION_TITLES[$key]),'enabled'=>(bool)($row['enabled'] ?? false),'sort_order'=>(int)($row['sort_order'] ?? 0),'item_limit'=>max(1,min($key==='lookbook_collection'?3:($key==='banners'?5:24),(int)($row['item_limit'] ?? 12)))];
            if (in_array($key,self::PRODUCT_KEYS,true) && isset($row['collection'])) $section['collection']=self::collection((array)$row['collection']);
            if (in_array($key,self::GROUP_KEYS,true)) {
                $tabs=[];
                foreach (array_slice((array)($row['tabs']??self::defaultTabs()),0,$key==='multi_collections'?6:12) as $tab) {
                    if (!is_array($tab)) continue;
                    $tabs[]=self::collection($tab)+['label'=>mb_substr((string)($tab['label']??'Collection'),0,60),'limit'=>max(1,min($key==='multi_collections'?4:24,(int)($tab['limit']??8)))];
                }
                $section['tabs']=$tabs ?: array_map(fn($tab)=>array_merge($tab,['limit'=>$key==='multi_collections'?4:$tab['limit']]),self::defaultTabs());
            }
            if (in_array($key,self::DIRECTORY_KEYS,true)) $section['selected_ids']=array_values(array_unique(array_filter(array_map('intval',array_slice((array)($row['selected_ids']??[]),0,50)),fn($id)=>$id>0)));
            if ($key==='categories') {
                $level=(string)($row['category_level'] ?? (!empty($section['selected_ids'])?'all':'0'));
                $section['category_level']=in_array($level,['all','0','1','2','3','4','5','6','7','8','9','10'],true)?$level:'all';
            }
            foreach (['banner_id','columns'] as $field) if (isset($row[$field])) $section[$field]=max(0,(int)$row[$field]);
            foreach (['subtitle','button_text','promo_text','hotspots'] as $field) if (isset($row[$field])) $section[$field]=mb_substr((string)$row[$field],0,1000);
            $sections[]=$section;
        }
        // Existing saved homepages receive the new optional section once. An explicit save
        // records the preference, so removing or hiding it in the builder remains respected.
        if (empty($saved['instagram_configured']) && isset($catalog['sections']['instagram']['instagram_gallery']) && count($sections)<24 && !in_array('instagram',array_column($sections,'section_key'),true)) {
            $sections[]=['section_key'=>'instagram','variant'=>'instagram_gallery','heading'=>self::SECTION_TITLES['instagram'],'enabled'=>true,'sort_order'=>max([0,...array_column($sections,'sort_order')])+10,'item_limit'=>6];
        }
        return ['header'=>$header,'footer'=>$footer,'sections'=>collect($sections)->sortBy('sort_order')->values()->all()];
    }
    /** Preview metadata is installed privately alongside the actual Blade components. */
    public function previewCatalog(array $catalog): array
    {
        $out = ['headers'=>[], 'footers'=>[], 'sections'=>[], 'pages'=>[]];
        $file = resource_path('storefront/preview-catalog.json');
        if (!is_file($file)) return $out;
        $raw = json_decode(file_get_contents($file),true);
        if (!is_array($raw)) return $out;
        $allSections = [];
        foreach ($catalog['sections'] as $variants) $allSections += $variants;
        foreach (['headers'=>$catalog['headers'],'footers'=>$catalog['footers'],'sections'=>$allSections] as $kind=>$allowed) {
            foreach ($allowed as $id=>$label) {
                $item = $raw[$kind][$id] ?? null;
                if (!is_array($item)) continue;
                $page = $item['page'] ?? ''; $fragment = $item['fragment'] ?? '';
                if (!is_string($page) || !preg_match('/^[a-z][a-z0-9-]{0,49}$/D',$page) || !is_string($fragment) || !preg_match('/^(?:header|footer|block)-[0-9]{2}$/D',$fragment)) continue;
                $relative = 'previews/'.$page.'--'.$fragment.'.jpg';
                $image = is_file(public_path('storefront-assets/'.$relative)) ? asset('storefront-assets/'.$relative) : null;
                $out[$kind][$id] = ['image'=>$image,'label'=>$label,'page'=>$page];
            }
        }
        foreach ((array)($raw['pages'] ?? []) as $page=>$info) {
            if (!is_string($page) || !preg_match('/^[a-z][a-z0-9-]{0,49}$/D',$page) || !is_array($info) || !isset($catalog['headers'][$info['header'] ?? ''])) continue;
            $preset = $info['preset'] ?? null;
            if (!is_array($preset) || !isset($catalog['footers'][$preset['footer'] ?? ''])) continue;
            $img = 'previews/'.$page.'--header-01.jpg';
            $thumb = 'images/demo/'.($page==='index'?'home-fashion-1':$page).'.jpg';
            if (!empty($info['genuine_thumbnail']) && is_file(public_path('storefront-assets/'.$thumb))) $img = $thumb;
            $out['pages'][$page] = ['label'=>(string)($info['label'] ?? $page),'image'=>is_file(public_path('storefront-assets/'.$img))?asset('storefront-assets/'.$img):null,'preset'=>$preset,'reference'=>is_file(resource_path('storefront/previews/'.$page.'.html'))?route('admin.storefront-layout.reference',$page):null,'original_thumbnail'=>!empty($info['genuine_thumbnail'])];
        }
        foreach (['multi_collection_columns','newsletter_banner','compact_list_grid','interactive_lookbook','lookbook_collection','category_promo_tiles'] as $id) {
            if (isset($allSections[$id])) $out['sections'][$id]=['image'=>asset('storefront-assets/previews/custom-'.$id.'.jpg'),'label'=>$allSections[$id]];
        }
        if (isset($catalog['footers']['ochaka_car_auto'])) $out['footers']['ochaka_car_auto']=['image'=>asset('storefront-assets/previews/custom-dark-footer.jpg'),'label'=>$catalog['footers']['ochaka_car_auto']];
        return $out;
    }
}
