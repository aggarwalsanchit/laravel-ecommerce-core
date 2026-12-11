<?php
namespace App\Services;
use App\Models\{Discount, Product};
final class StorefrontWelcomeOffer
{
    public static function find(): ?Discount
    {
        $offers=Discount::where('status',true)->where('is_featured',true)->where('is_automatic',false)
            ->where('discount_type','percentage')->whereBetween('discount_value',[0.01,100])
            ->where('free_shipping_only',false)->whereNotNull('code')->where('code','!=','')
            ->where(fn($q)=>$q->whereNull('user_groups')->orWhereJsonLength('user_groups',0))
            ->where(fn($q)=>$q->whereNull('start_date')->orWhere('start_date','<=',now()))
            ->where(fn($q)=>$q->whereNull('end_date')->orWhere('end_date','>=',now()))
            ->where(fn($q)=>$q->whereNull('total_usage_limit')->orWhereColumn('used_count','<','total_usage_limit'))
            ->where(fn($q)=>$q->whereNull('max_usage_per_user')->orWhere('max_usage_per_user','>',0))
            ->whereIn('target_type',['all_products','products'])->orderByDesc('discount_value')->limit(30)->get();
        foreach($offers as $offer){
            $products=Product::storefrontVisible();
            if($offer->target_type==='products')$products->whereIn('products.id',array_filter($offer->target_ids??[],'is_numeric'));
            if($products->exists())return $offer;
        }
        return null;
    }
}
