<?php
namespace App\Services;
use App\Models\{Product,OrderItem};
class StorefrontReviewData {
 public static function eligibleOrders($q,int $productId) {
  return $q->where('status','delivered')->where('payment_status','paid')->where('refunded_amount',0)->whereHas('items',fn($i)=>$i->where('product_id',$productId));
 }
 public const SAMPLE_COMMENTS = ['Demo review: the colour and silhouette are lovely. The size selector and gallery worked well.','Demo review: easy to style and a comfortable-looking fit. This is sample feedback, not a verified purchase.'];
 public static function publicReviews(Product $product) {
  return $product->ratings()->where('is_approved',true)->whereBetween('rating',[1,5])->when(app()->environment(['local','testing']),fn($q)=>$q,fn($q)=>$q->where(fn($q)=>$q->whereNull('comment')->orWhereNotIn('comment',self::SAMPLE_COMMENTS)));
 }
 public function forProduct(Product $product):array {
  $r=request(); $star=$r->query('review_star'); $sort=$r->query('review_sort'); $verified=$r->query('review_verified')==='1';
  $star=is_string($star)&&in_array($star,['1','2','3','4','5'],true)?(int)$star:null;
  $sort=is_string($sort)&&in_array($sort,['latest','oldest','highest','lowest'],true)?$sort:'latest';
  $query=self::publicReviews($product)->with('user:id,name,avatar');
  $ratingCounts=self::publicReviews($product)->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total','rating');
  $ratingTotal=$ratingCounts->sum();
  $ratingAverage=$ratingTotal?$ratingCounts->map(fn($count,$rating)=>$count*$rating)->sum()/$ratingTotal:0;
  $ownReview=auth('web')->check()?$product->ratings()->where('user_id',auth('web')->id())->first():null;

  if($star)$query->where('rating',$star);
  if($verified)$query->whereHas('user.orders',fn($q)=>self::eligibleOrders($q,$product->id));
  match($sort){'oldest'=>$query->oldest('created_at')->orderBy('id'),'highest'=>$query->orderByDesc('rating')->latest('id'),'lowest'=>$query->orderBy('rating')->latest('id'),default=>$query->latest('created_at')->latest('id')};
  $reviews=$query->paginate(10,['*'],'reviews_page')->withQueryString()->fragment('customer-reviews');
  $userIds=$reviews->getCollection()->pluck('user_id')->filter()->unique();
  $purchases=OrderItem::query()->where('product_id',$product->id)->whereHas('order',fn($q)=>self::eligibleOrders($q,$product->id)->whereIn('user_id',$userIds))->with(['order:id,user_id','color:id,name','size:id,name'])->latest('id')->get()->groupBy(fn($i)=>$i->order->user_id);
  return ['ratingCounts'=>$ratingCounts,'ratingTotal'=>$ratingTotal,'ratingAverage'=>$ratingAverage,'ownReview'=>$ownReview,'reviews'=>$reviews,'reviewPurchases'=>$purchases,'reviewStar'=>$star,'reviewSort'=>$sort,'reviewVerified'=>$verified,'canReview'=>auth('web')->check()];
 }
}
