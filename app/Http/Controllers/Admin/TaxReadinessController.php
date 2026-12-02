<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\GstDraftCalculation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
class TaxReadinessController extends Controller {
 private function actor(Request $r){$a=$r->user('admin');abort_unless($a?->is_active && $a->hasRole('super_admin'),403);return $a;}
 public function index(Request $r){$this->actor($r);$d=$r->validate(['q'=>'nullable|string|max:100']);$products=DB::table('products as p')->leftJoin('product_tax_classifications as t','t.product_id','=','p.id')->leftJoin('shops as s','s.id','=','p.shop_id')->whereNull('p.deleted_at')->when($d['q']??null,fn($q,$v)=>$q->where(fn($q)=>$q->where('p.name','like','%'.$v.'%')->orWhere('p.sku','like','%'.$v.'%')))->select('p.id','p.name','p.sku','s.shop_name','t.hsn_code','t.rate_basis_points','t.review_note','t.reviewed_at')->orderByDesc('p.id')->paginate(20)->withQueryString();
 $missing=DB::table('products as p')->leftJoin('product_tax_classifications as t','t.product_id','=','p.id')->whereNull('p.deleted_at')->whereNull('t.product_id')->count();
 $shops=DB::table('shops as s')->leftJoin('shop_tax_infos as t','t.shop_id','=','s.id')->where('s.account_status','verified')->select('s.id','s.shop_name','t.gst_type','t.gst_number','s.shop_address','s.shop_state')->orderBy('s.id')->paginate(20,['*'],'shops_page')->withQueryString();
 return view('management.pages.tax-readiness',compact('products','shops','missing'));}
 public function save(Request $r,int $id){$a=$this->actor($r);$product=Product::findOrFail($id);$d=$r->validate(['hsn_code'=>['required','regex:/^(\d{4}|\d{6}|\d{8})$/D'],'rate_basis_points'=>'required|integer|min:0|max:10000','review_note'=>'required|string|max:1000','password'=>'required|string|max:255']);abort_unless(Hash::check($d['password'],$a->password),403);
 DB::table('product_tax_classifications')->upsert([['product_id'=>$product->id,'hsn_code'=>$d['hsn_code'],'rate_basis_points'=>$d['rate_basis_points'],'review_note'=>$d['review_note'],'reviewed_at'=>now(),'created_at'=>now(),'updated_at'=>now()]],['product_id'],['hsn_code','rate_basis_points','review_note','reviewed_at','updated_at']);return back()->with('success','Draft tax classification saved. Checkout prices are unchanged.');}
 public function calculate(Request $r){$this->actor($r);$d=$r->validate(['base_paise'=>'required|integer|min:0|max:999999999999','rate_basis_points'=>'required|integer|min:0|max:10000','supply'=>'required|in:cgst_sgst,cgst_utgst,igst']);return back()->with('gst_draft',GstDraftCalculation::split((int)$d['base_paise'],(int)$d['rate_basis_points'],$d['supply']));}
}
