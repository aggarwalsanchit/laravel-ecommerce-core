<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Services\StorefrontMenu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class StorefrontMenuController extends Controller
{
    private function authorizeAdmin(Request $request): void {
        $admin=$request->user('admin'); abort_unless($admin && $admin->is_active && $admin->hasRole('super_admin'),403);
    }
    public function index(Request $request, StorefrontMenu $menu) {
        $this->authorizeAdmin($request);
        return view('management.pages.storefront-menu',['menu'=>$menu->menu(),'choices'=>$menu->links(),'categoryChoices'=>$menu->categoryChoices()]);
    }
    private function footerLinkRule(array $allowed): \Closure {
        return static function($attribute,$value,$fail) use ($allowed) {
            if (is_string($value) && in_array($value,$allowed,true)) return;
            if (is_array($value) && !array_diff(array_keys($value),['label','url']) && is_string($value['label']??null) && trim($value['label'])!=='' && mb_strlen($value['label'])<=100 && is_string($value['url']??null) && strlen($value['url'])<=2000 && StorefrontMenu::validFooterUrl($value['url'])) return;
            $fail('Invalid footer link. Use a valid site path or HTTP(S) URL.');
        };
    }
    public function save(Request $request, StorefrontMenu $menu) {
        $this->authorizeAdmin($request);
        $allowed=array_keys($menu->links());
        $topAllowed=array_keys(array_filter($menu->links(),fn($link)=>!empty($link['url'])));
        $request->merge(['configuration'=>json_decode((string)$request->input('configuration'),true)]);
        $data=$request->validate([
            'configuration'=>['required','array:top,footer,footer_custom,footer_content,footer_bottom,shop_categories,shop_banner,mega_recent_products'],
            'configuration.mega_recent_products'=>['sometimes','boolean'],
            'configuration.shop_banner'=>['sometimes','array:enabled,image,heading,subtitle,button,url'],
            'configuration.shop_banner.enabled'=>['required_with:configuration.shop_banner','boolean'],
            'configuration.shop_banner.image'=>['nullable','string','max:2000',fn($a,$v,$fail)=>StorefrontMenu::validFooterUrl($v) ?: $fail('Use a site path or HTTP(S) image URL.')],
            'configuration.shop_banner.url'=>['nullable','string','max:2000',fn($a,$v,$fail)=>StorefrontMenu::validFooterUrl($v) ?: $fail('Invalid banner link.')],
            'configuration.shop_banner.heading'=>['nullable','string','max:100'],
            'configuration.shop_banner.subtitle'=>['nullable','string','max:100'],
            'configuration.shop_banner.button'=>['nullable','string','max:60'],
            'configuration.shop_categories'=>['required','array:mode,level,ids'],
            'configuration.shop_categories.mode'=>['required',Rule::in(['root','level','all','selected'])],
            'configuration.shop_categories.level'=>['required','integer','min:1','max:20'],
            'configuration.shop_categories.ids'=>['present','array','max:100'],
            'configuration.shop_categories.ids.*'=>['integer','distinct',Rule::in(array_keys($menu->categoryChoices()))],
            'configuration.top'=>['present','array','max:20'],
            'configuration.top.*'=>['array:label,destination,type,groups'],
            'configuration.top.*.label'=>['required','string','max:60'],
            'configuration.top.*.destination'=>['required',Rule::in($topAllowed)],
            'configuration.top.*.type'=>['required',Rule::in(['link','dropdown','mega'])],
            'configuration.top.*.groups'=>['present','array','max:5'],
            'configuration.top.*.groups.*'=>['array:title,links'],
            'configuration.top.*.groups.*.title'=>['nullable','string','max:60'],
            'configuration.top.*.groups.*.links'=>['present','array','max:50'],
            'configuration.top.*.groups.*.links.*'=>[Rule::in($topAllowed)],
            'configuration.footer_custom'=>['required','boolean'],
            'configuration.footer'=>['required','array','size:3'],
            'configuration.footer.*'=>['array:title,links'],
            'configuration.footer.*.title'=>['nullable','string','max:60'],
            'configuration.footer.*.links'=>['present','array','max:30'],
             'configuration.footer.*.links.*'=>[$this->footerLinkRule($allowed)],
            'configuration.footer_bottom'=>['required','array:title,links'],
            'configuration.footer_bottom.title'=>['nullable','string','max:60'],
            'configuration.footer_bottom.links'=>['present','array','max:30'],
            'configuration.footer_bottom.links.*'=>[$this->footerLinkRule($allowed)],
            'configuration.footer_content'=>['present','array:contact_title,contact_address,contact_phone,contact_email,contact_map_url,newsletter_title,newsletter_text,newsletter_button,footer_text,social_facebook,social_instagram,social_twitter,social_tiktok'],
            'configuration.footer_content.*'=>['nullable','string','max:2000'],
            'configuration.footer_content.contact_email'=>['nullable','email','max:254'],
            'configuration.footer_content.contact_map_url'=>['nullable','url:http,https','max:2000'],
            'configuration.footer_content.social_facebook'=>['nullable','url:http,https','max:2000'],
            'configuration.footer_content.social_instagram'=>['nullable','url:http,https','max:2000'],
            'configuration.footer_content.social_twitter'=>['nullable','url:http,https','max:2000'],
            'configuration.footer_content.social_tiktok'=>['nullable','url:http,https','max:2000'],
        ])['configuration'];
        DB::table('storefront_menu_settings')->updateOrInsert(['id'=>1],['configuration'=>json_encode($data,JSON_THROW_ON_ERROR),'updated_at'=>now()]);
        if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Storefront menu saved.']); return redirect()->route('admin.storefront-menu.index')->with('success','Storefront menu saved.');
    }
}
