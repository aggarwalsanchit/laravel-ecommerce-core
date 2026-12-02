<?php
namespace App\Http\Controllers;
use App\Models\{Product,ProductQuestion,ProductAnswer};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ProductQuestionController extends Controller {
 private function context(bool $write=false): array {
  $admin=request()->routeIs('admin.*'); $panel=$admin?'admin':'vendor'; $u=auth($panel)->user();
  abort_unless($u && $u->can($admin?'view_all_products':'view_products') && (!$write || $u->can($admin?'edit_all_products':'edit_products')),403);
  if(!$admin) abort_unless($u->is_active && $u->shop?->isVerified(),403);
  return [$panel,$u,$admin?null:(int)$u->shop_id];
 }
 public function store(Request $r,int $id){
  $u=auth('web')->user(); abort_unless($u?->is_active,403);
  $d=$r->validate(['question'=>'required|string|min:5|max:1000']);
  DB::transaction(function()use($u,$id,$d){
   $p=Product::storefrontVisible()->lockForUpdate()->findOrFail($id);
   $q=trim($d['question']); abort_unless(mb_strlen($q)>=5,422);
   if(!ProductQuestion::where('product_id',$p->id)->where('user_id',$u->id)->where('question',$q)->exists()) ProductQuestion::create(['product_id'=>$p->id,'user_id'=>$u->id,'question'=>$q,'is_approved'=>false,'is_answered'=>false]);
  }); return back()->with('success','Question submitted for moderation.');
 }
 private function scoped($shop){return ProductQuestion::query()->whereHas('product',fn($q)=>$q->when($shop!==null,fn($q)=>$q->where('shop_id',$shop)));}
 public function index(Request $r){
  [$panel,$u,$shop]=$this->context(); $status=$r->validate(['status'=>'nullable|in:pending,approved,answered,unanswered'])['status']??null;
  $q=$this->scoped($shop)->with(['product:id,name,shop_id','answer']);
  if($status==='pending'||$status==='approved')$q->where('is_approved',$status==='approved');
  if($status==='answered'||$status==='unanswered')$q->where('is_answered',$status==='answered');
  $rows=$q->latest('id')->paginate(20)->withQueryString(); $canWrite=$u->can($panel==='admin'?'edit_all_products':'edit_products');
  return view('management.pages.product-questions',compact('panel','rows','status','canWrite'));
 }
 public function update(Request $r,int $id){
  [$panel,$u,$shop]=$this->context(true); $d=$r->validate(['action'=>'required|in:answer,approve,hide','answer'=>'required_if:action,answer|nullable|string|max:2000']);
  abort_unless($panel==='admin'||$d['action']==='answer',403);
  DB::transaction(function()use($panel,$u,$shop,$id,$d){
   $initial=$this->scoped($shop)->findOrFail($id);
   Product::query()->when($shop!==null,fn($q)=>$q->where('shop_id',$shop))->lockForUpdate()->findOrFail($initial->product_id);
   $q=$this->scoped($shop)->lockForUpdate()->findOrFail($id);
   if($d['action']==='answer'){
    $answer=trim($d['answer']); abort_unless($answer!=='',422);
    // Hide edited content until an administrator approves it again.
    ProductAnswer::where('question_id',$id)->delete();
    ProductAnswer::create(['question_id'=>$id,'answer'=>$answer,'answered_by'=>$panel==='admin'?$u->id:null,'guest_name'=>$panel==='vendor'?'Seller':null]);
    $q->update(['is_answered'=>true,'is_approved'=>false]);
   }else $q->update(['is_approved'=>$d['action']==='approve']);
  }); return back()->with('success','Question updated.');
 }
}
