<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\WebsiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Storage};
class WebsiteSettingsController extends Controller
{
    private function actor(Request $request) {
        $admin = $request->user('admin');
        abort_unless($admin && $admin->is_active && $admin->hasRole('super_admin'),403);
        return $admin;
    }
    public const GROUPS = [
        'Checkout'=>['guest_checkout_enabled'],
        'Receipt Branding'=>['receipt_brand_name','receipt_footer_text'],
        'General'=>['website_name','website_tagline','website_description','website_keywords'],
        'Branding'=>['logo_light_alt_tag','logo_dark_alt_tag','logo_small_alt_tag'],
        'Contact'=>['contact_email','contact_phone','contact_whatsapp','contact_address','contact_city','contact_state','contact_country','contact_postal_code','contact_map_url'],
        'Social media'=>['social_facebook','social_twitter','social_instagram','social_linkedin','social_youtube','social_pinterest','social_tiktok'],
        'Footer'=>['footer_copyright_text','footer_description'],
        'Media Settings'=>['media_upload_mb','media_quality','media_dimension'],
        'SEO'=>['seo_meta_title','seo_meta_description','seo_meta_keywords','seo_author'],
    ];
    public const IMAGES = ['logo_light','logo_dark','logo_small','logo_favicon'];
    public function index(Request $request) {
        $this->actor($request);
        $settings=WebsiteSetting::current() ?? new WebsiteSetting(['website_name'=>config('app.name')]);
        return view('management.pages.website-settings',['settings'=>$settings,'groups'=>self::GROUPS,'images'=>self::IMAGES]);
    }
    public function update(Request $request) {
        $admin=$this->actor($request);
        $rules=['password'=>'required|string','footer_show_social_icons'=>'required|boolean'];
        foreach(self::GROUPS as $fields) foreach($fields as $field) $rules[$field]='present|nullable|string|max:255';
        $rules['receipt_brand_name']='present|nullable|string|max:120';
        $rules['receipt_footer_text']='present|nullable|string|max:500';
        $rules['guest_checkout_enabled']='required|boolean';
        $rules['media_upload_mb']='required|integer|min:1|max:10';
        $rules['media_quality']='required|integer|min:50|max:95';
        $rules['media_dimension']='required|integer|min:800|max:4096';
        $rules['website_name']='required|string|max:120';
        $rules['contact_email']='present|nullable|email|max:255';
        foreach(array_merge(self::GROUPS['Social media'],['contact_map_url']) as $field) $rules[$field]='present|nullable|url:http,https|max:255';
        foreach(['footer_description','footer_copyright_text','seo_meta_description','seo_meta_keywords'] as $field) $rules[$field]='present|nullable|string|max:2000';
        foreach(self::IMAGES as $field) $rules[$field]='nullable|file|image|mimes:jpg,jpeg,png,webp|max:'.\App\Services\MediaSettings::limit(2048).'|dimensions:max_width=2048,max_height=2048';
        $data=$request->validate($rules);
        abort_unless(Hash::check($data['password'],$admin->password),403);
        unset($data['password']);
        $new=[];
        try {
            foreach(self::IMAGES as $field) {
                unset($data[$field]);
                if($request->hasFile($field)) {
                    $path=$request->file($field)->store('branding','public');
                    if(!$path) throw new \RuntimeException('Image storage failed.');
                    $new[]=$path; $data[$field]=$path;
                }
            }
            DB::transaction(function() use($data) {
                $settings=WebsiteSetting::query()->orderBy('id')->lockForUpdate()->first();
                if(!$settings) $settings=new WebsiteSetting(['currency_code'=>'INR','currency_symbol'=>'₹']);
                $settings->fill($data)->save();
            });
        } catch(\Throwable $e) {
            Storage::disk('public')->delete($new); throw $e;
        }
        return back()->with('success','Website settings saved.');
    }
}
