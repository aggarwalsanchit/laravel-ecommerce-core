<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class CmsSupportController extends Controller {
 public function faqs(){ if (\App\Services\StorefrontPages::view('frontend.pages.faqs')==='storefront.pages.pages.faqs') return view('storefront.pages.pages.faqs'); $categories=DB::table('cms_faq_categories')->where('is_published',true)->orderBy('sort_order')->orderBy('id')->get();$questions=DB::table('cms_faqs')->whereIn('category_id',$categories->pluck('id'))->where('is_published',true)->orderBy('sort_order')->orderBy('id')->get()->groupBy('category_id');return view(\App\Services\StorefrontPages::view('frontend.pages.faqs'),compact('categories','questions'));}
 public function contact(Request $r){abort_unless(CmsPage::where('slug','contact-us')->where('is_published',true)->exists(),404);$v=$r->validate(['name'=>'required|string|max:150','email'=>'required|email|max:254','subject'=>'required|string|max:200','message'=>'required|string|max:5000','website'=>'nullable|string|max:0']);unset($v['website']);DB::table('cms_contact_enquiries')->insert($v+['status'=>'new','created_at'=>now(),'updated_at'=>now()]);return redirect()->route('frontend.pages.show','contact-us')->with('contact_success','Your enquiry has been received.');}
}
