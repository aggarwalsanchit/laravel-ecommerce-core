<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\{HomepageSections, StorefrontLayouts};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StorefrontLayoutController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        $admin = $request->user('admin');
        abort_unless($admin && $admin->is_active && $admin->hasRole('super_admin'),403);
    }

    public function index(Request $request, StorefrontLayouts $layouts, HomepageSections $legacy)
    {
        $this->authorizeAdmin($request);
        $catalog = $layouts->catalog();
        $available = $layouts->available($catalog);
        $configuration = $available ? $layouts->current($catalog,$legacy) : [];
        $designs = $available ? $layouts->previewCatalog($catalog) : ['headers'=>[], 'footers'=>[], 'sections'=>[], 'pages'=>[]];
         $collectionChoices=$available ? app(\App\Services\StorefrontCollectionQuery::class)->choices() : [];
        return view('management.pages.storefront-layout',compact('catalog','available','configuration','designs','collectionChoices'));
    }

    private function validatedConfiguration(Request $request, StorefrontLayouts $layouts): array
    {
        $this->authorizeAdmin($request);
        $catalog = $layouts->catalog();
        abort_unless($layouts->available($catalog),409,'Storefront module not installed.');
        $rules = [
            'header'=>['required','string',Rule::in(array_keys($catalog['headers']))],
            'footer'=>['required','string',Rule::in(array_keys($catalog['footers']))],
            'sections'=>['sometimes','array','max:24'],
            'sections.*'=>['required','array:section_key,variant,heading,enabled,sort_order,item_limit,tabs,collection,banner_id,columns,subtitle,button_text,promo_text,hotspots,selected_ids,category_level'],
            'sections.*.section_key'=>['required','string',Rule::in(array_keys(array_filter($catalog['sections'])))],
            'sections.*.variant'=>['required','string','max:50'],
            'sections.*.heading'=>['required','string','max:120'],
            'sections.*.enabled'=>['required','boolean'],
            'sections.*.sort_order'=>['required','integer','min:0','max:100000'],
            'sections.*.tabs'=>['sometimes','array','min:1','max:12'],
            'sections.*.tabs.*'=>['required','array:source,label,limit,categories,brands,colors,sizes,attributes,products'],
            'sections.*.tabs.*.source'=>['required',Rule::in(array_keys(StorefrontLayouts::TAB_SOURCES))],
            'sections.*.tabs.*.label'=>['required','string','max:60'],
            'sections.*.tabs.*.limit'=>['required','integer','min:1','max:24'],
            'sections.*.item_limit'=>['required','integer','min:1','max:24'],
            'sections.*.collection'=>['sometimes','array:source,categories,brands,colors,sizes,attributes,products'],
            'sections.*.collection.source'=>['required_with:sections.*.collection',Rule::in(array_keys(StorefrontLayouts::TAB_SOURCES))],
            'sections.*.banner_id'=>['nullable','integer','min:0'],
            'sections.*.columns'=>['nullable','integer','min:2','max:4'],
            'sections.*.subtitle'=>['nullable','string','max:500'],
            'sections.*.button_text'=>['nullable','string','max:60'],
            'sections.*.promo_text'=>['nullable','string','max:120'],
            'sections.*.category_level'=>['sometimes','string',Rule::in(['all','0','1','2','3','4','5','6','7','8','9','10'])],
            'sections.*.selected_ids'=>['sometimes','array','max:50'],
            'sections.*.selected_ids.*'=>['integer','min:1'],
            'sections.*.hotspots'=>['nullable','string','max:1000'],
        ];
        foreach (['sections.*.collection','sections.*.tabs.*'] as $prefix) foreach(StorefrontLayouts::FILTER_KEYS as $field){
            $rules[$prefix.'.'.$field]=['sometimes','array','max:50'];
            $rules[$prefix.'.'.$field.'.*']=['integer','min:1'];
        }
        $data=$request->validate($rules);
        $data['sections'] = array_values($data['sections'] ?? []);
        foreach ($data['sections'] as $i => &$section) {
            if (!isset($catalog['sections'][$section['section_key']][$section['variant']])) throw ValidationException::withMessages(['sections'=>"Section ".($i+1).": choose an installed layout for its content type."]);
            if ($section['section_key']==='banners' && $section['item_limit']>5) throw ValidationException::withMessages(['sections'=>'Banner sections support at most five items.']);
            if (in_array($section['section_key'],StorefrontLayouts::GROUP_KEYS,true)) {
                if (empty($section['tabs'])) throw ValidationException::withMessages(['sections'=>'Add at least one product tab.']);
                $section['tabs']=array_values($section['tabs']);
                if ($section['section_key']==='multi_collections' && count($section['tabs'])>6) throw ValidationException::withMessages(['sections'=>'Multi-column collections support up to six groups.']);
            } else unset($section['tabs']);
            if ($section['section_key']!=='categories') unset($section['category_level']);
            if (!in_array($section['section_key'],StorefrontLayouts::DIRECTORY_KEYS,true)) unset($section['selected_ids']);
            if (isset($section['collection'])) $section['collection']=StorefrontLayouts::collection($section['collection']);
            if (!in_array($section['section_key'],StorefrontLayouts::PRODUCT_KEYS,true)) unset($section['collection']);
            $section['enabled'] = (bool)$section['enabled'];
            $section['sort_order'] = (int)$section['sort_order'];
            $section['item_limit'] = (int)$section['item_limit'];
        }
        unset($section);
        $data['sections'] = collect($data['sections'])->sortBy('sort_order')->values()->all();
        $data['instagram_configured'] = true;
        return $data;
    }

    public function save(Request $request, StorefrontLayouts $layouts)
    {
        $data = $this->validatedConfiguration($request,$layouts);
        DB::table('storefront_layout_settings')->upsert([['id'=>1,'configuration'=>json_encode($data,JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]],['id'],['configuration','updated_at']);
        if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Storefront homepage saved.']); return back()->with('success','Storefront homepage saved.');
    }
    public function preview(Request $request, StorefrontLayouts $layouts, \App\Http\Controllers\Frontend\StorefrontHomeController $home, \App\Services\HomepageFeatures $featured, \App\Http\Controllers\Frontend\HomeController $legacyHome)
    {
        $data = $this->validatedConfiguration($request,$layouts);
        return $home->renderConfiguration($data,$featured,$legacyHome,true);
    }

    public function reference(Request $request, string $design, StorefrontLayouts $layouts)
    {
        $this->authorizeAdmin($request);
        $catalog = $layouts->catalog();
        abort_unless($layouts->available($catalog),404);
        $previews = $layouts->previewCatalog($catalog);
        abort_unless(preg_match('/^[a-z][a-z0-9-]{0,49}$/D',$design) && isset($previews['pages'][$design]),404);
        $path = resource_path('storefront/previews/'.$design.'.html');
        abort_unless(is_file($path),404);
        $html = str_replace('__SF_ASSET__',e(asset('storefront-assets')),file_get_contents($path));
        return response($html,200,[
            'Content-Type'=>'text/html; charset=UTF-8',
            'Cache-Control'=>'private, no-store',
            'X-Robots-Tag'=>'noindex, nofollow',
            'Content-Security-Policy'=>"default-src 'none'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self' data:; frame-ancestors 'self'; form-action 'none'; base-uri 'none'; sandbox allow-scripts",
        ]);
    }
}
