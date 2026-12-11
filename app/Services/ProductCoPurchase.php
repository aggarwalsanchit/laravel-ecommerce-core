<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProductCoPurchase
{
    public const MIN_ORDERS = 2;
    public const MAX_RECOMMENDATIONS = 2;

    private function pairs(?int $shopId = null)
    {
        return DB::table('order_items as a')
            ->join('orders as o', 'o.id', '=', 'a.order_id')
            ->join('order_items as b', 'b.order_id', '=', 'a.order_id')
            ->join('products as pa', 'pa.id', '=', 'a.product_id')
            ->join('products as pb', 'pb.id', '=', 'b.product_id')
            ->whereColumn('pa.shop_id', 'o.shop_id')
            ->whereColumn('pb.shop_id', 'o.shop_id')
            ->whereNull('o.deleted_at')
            ->where('o.payment_status', 'paid')
            ->whereIn('o.status', ['confirmed','processing','packed','shipped','out_for_delivery','delivered'])
            ->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('order_payments as op')
                    ->join('checkout_payment_attempts as ca', 'ca.id', '=', 'op.checkout_attempt_id')
                    ->whereColumn('op.order_id', 'o.id')->where('ca.financial_review', true);
            })
            ->when($shopId !== null, fn ($q) => $q->where('o.shop_id', $shopId))
            ->whereNotIn('a.item_status', ['cancelled','returned','refunded'])
            ->whereNotIn('b.item_status', ['cancelled','returned','refunded'])
            ->whereRaw('a.quantity > COALESCE(a.quantity_refunded, 0)')
            ->whereRaw('b.quantity > COALESCE(b.quantity_refunded, 0)');
    }

    private function crossShopCounts(Product $product): array
    {
        $validStatuses=['confirmed','processing','packed','shipped','out_for_delivery','delivered'];
        $rows=DB::table('order_items as a')
            ->join('orders as oa','oa.id','=','a.order_id')
            ->join('order_payments as opa','opa.order_id','=','oa.id')
            ->join('checkout_payment_attempts as ca','ca.id','=','opa.checkout_attempt_id')
            ->join('order_payments as opb','opb.checkout_attempt_id','=','ca.id')
            ->join('orders as ob','ob.id','=','opb.order_id')
            ->join('order_items as b','b.order_id','=','ob.id')
            ->join('products as pb','pb.id','=','b.product_id')
            ->where('a.product_id',$product->id)->where('oa.shop_id',$product->shop_id)
            ->whereColumn('oa.shop_id','!=','ob.shop_id')->whereColumn('pb.shop_id','ob.shop_id')
            ->where('ca.financial_review',false)->where('opa.status','completed')->where('opb.status','completed')
            ->whereNull('oa.deleted_at')->whereNull('ob.deleted_at')
            ->where('oa.payment_status','paid')->where('ob.payment_status','paid')
            ->whereIn('oa.status',$validStatuses)->whereIn('ob.status',$validStatuses)
            ->whereNotIn('a.item_status',['cancelled','returned','refunded'])->whereNotIn('b.item_status',['cancelled','returned','refunded'])
            ->whereRaw('a.quantity > COALESCE(a.quantity_refunded,0)')->whereRaw('b.quantity > COALESCE(b.quantity_refunded,0)')
            ->whereIn('b.product_id',Product::storefrontVisible()->select('products.id'))
            ->selectRaw('b.product_id as product_id, COUNT(DISTINCT ca.id) as together_count')
            ->groupBy('b.product_id')->havingRaw('COUNT(DISTINCT ca.id) >= ?', [self::MIN_ORDERS])
            ->orderByDesc('together_count')->orderBy('b.product_id')->get();
        return $rows->all();
    }

    public function recommendations(Product $product): Collection
    {
        $ranked = $this->pairs((int) $product->shop_id)
            ->where('a.product_id', $product->id)->where('b.product_id', '!=', $product->id)
            ->whereIn('b.product_id', Product::storefrontVisible()->select('products.id'))
            ->selectRaw('b.product_id as product_id, COUNT(DISTINCT o.id) as together_count')
            ->groupBy('b.product_id')->havingRaw('COUNT(DISTINCT o.id) >= ?', [self::MIN_ORDERS])
            ->orderByDesc('together_count')->orderBy('b.product_id');
        $result = collect();
        $designs = app(StorefrontProductDesigns::class);
        $rankedRows=$ranked->get()->concat($this->crossShopCounts($product))->sort(function($a,$b){return ((int)$b->together_count <=> (int)$a->together_count) ?: ((int)$a->product_id <=> (int)$b->product_id);});
        foreach ($rankedRows as $row) {
            $candidate = Product::storefrontVisible()
                ->with(['mainImage','images','variants.color','variants.size','tierPrices'])->find($row->product_id);
            if (!$candidate) continue;
            $inventory = $designs->inventory($candidate);
            if (!collect($inventory)->contains(fn ($v) => $v['inStock'])) continue;
            $candidate->setAttribute('co_purchase_count', (int) $row->together_count);
            $candidate->setAttribute('co_purchase_inventory', $inventory);
            $result->push($candidate);
            if ($result->count() >= self::MAX_RECOMMENDATIONS) break;
        }
        return $result;
    }

    public function report(?int $shopId, string $start, string $end): Collection
    {
        return $this->pairs($shopId)->whereColumn('a.product_id', '<', 'b.product_id')
            ->whereDate('o.created_at', '>=', $start)->whereDate('o.created_at', '<=', $end)
            ->selectRaw('a.product_id as first_id, b.product_id as second_id, pa.name as first_name, pb.name as second_name, COUNT(DISTINCT o.id) as together_count')
            ->groupBy('a.product_id','b.product_id','pa.name','pb.name')
            ->orderByDesc('together_count')->orderBy('a.product_id')->orderBy('b.product_id')->limit(20)->get();
    }
}
