<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\{Product,ProductRating,User,WebsiteSetting};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class StorefrontReviewController extends Controller {
 public function index(Request $r,int $product){
  abort_unless(WebsiteSetting::showDetailRatings(),404);
  $product=Product::storefrontVisible()->findOrFail($product);
  $data=app(\App\Services\StorefrontReviewData::class)->forProduct($product);
  $data['reviews']->withPath(route('frontend.storefront.products.show',$product->slug));
  return response()->view('storefront.products.review-results',$data+compact('product'))->header('Cache-Control','private, no-store');
 }
 public function store(Request $r,int $product) {
  abort_unless(WebsiteSetting::showDetailRatings(),404);
  $p=Product::storefrontVisible()->findOrFail($product); $u=$r->user('web');
  $d=$r->validate(['rating'=>'required|integer|between:1,5','comment'=>'required|string|max:2000','photos'=>'nullable|array|max:4','photos.*'=>'required|image|mimes:jpg,jpeg,png,webp|max:3072|dimensions:max_width=3000,max_height=3000','remove_photos'=>'nullable|boolean']);
  $disk=Storage::disk('local'); $new=[]; $old=[];
  try {
   foreach($r->file('photos',[]) as $file){
    if(!function_exists('imagecreatefromstring')||!function_exists('imagewebp'))throw ValidationException::withMessages(['photos'=>'Photo uploads require PHP GD with WebP support.']);
    $image=@imagecreatefromstring(file_get_contents($file->getRealPath()));
    if(!$image)throw ValidationException::withMessages(['photos'=>'Unable to decode the photo.']);
    $path='review-photos/'.Str::uuid().'.webp';
    ob_start(); try {$ok=imagewebp($image,null,85);$bytes=ob_get_contents();}finally{ob_end_clean();imagedestroy($image);}
    if(!$ok || !$bytes || !$disk->put($path,$bytes))throw ValidationException::withMessages(['photos'=>'Unable to save the photo.']);
    $new[]=$path;
   }
   DB::transaction(function()use($u,$p,$d,$new,&$old){
    User::whereKey($u->id)->lockForUpdate()->firstOrFail();
    $review=$u->ratings()->where('product_id',$p->id)->first();
    $data=['rating'=>$d['rating'],'comment'=>$d['comment'],'is_approved'=>false,'admin_reply'=>null,'replied_by'=>null,'replied_at'=>null];
    if($new || !empty($d['remove_photos'])){$old=$review?->images??[];$data['images']=$new;}
    $review=$u->ratings()->updateOrCreate(['product_id'=>$p->id],$data);
    if($review->wasRecentlyCreated||$review->wasChanged())app(\App\Services\ProductEngagement::class)->tryRecord($p,$review->wasRecentlyCreated?'rating_submit':'rating_update',rating:(int)$d['rating']);
   });
  }catch(\Throwable $e){foreach($new as $path)$disk->delete($path);throw $e;}
  foreach($old as $path)if(is_string($path)&&preg_match('~^review-photos/[a-f0-9-]+\.webp$~D',$path))$disk->delete($path);
  return redirect(route($r->boolean('quick_view')?'frontend.storefront.products.quick':'frontend.storefront.products.show',$p->slug).'#customer-reviews')->with('success','Review submitted for moderation.');
 }
 public function photo(int $rating,int $index){
  $review=ProductRating::findOrFail($rating);$admin=auth('admin')->user();
  $moderator=$admin && $admin->is_active && $admin->hasRole('super_admin');
  abort_unless($moderator || ($review->is_approved && WebsiteSetting::showDetailRatings() && Product::storefrontVisible()->whereKey($review->product_id)->exists()),404);
  $path=$review->images[$index]??null;
  abort_unless(is_string($path)&&preg_match('~^review-photos/[a-f0-9-]+\.webp$~D',$path)&&Storage::disk('local')->exists($path),404);
  return Storage::disk('local')->response($path,null,['Content-Type'=>'image/webp','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
 }
}
