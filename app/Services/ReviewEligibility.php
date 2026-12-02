<?php
namespace App\Services;
use App\Models\User;
class ReviewEligibility {
 public function allows(User $user, int $productId): bool {
  return $user->orders()->where('status','delivered')->where('payment_status','paid')->where('refunded_amount',0)->whereHas('items',fn($q)=>$q->where('product_id',$productId))->exists();
 }
}
