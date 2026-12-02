<?php
namespace App\Services;

use App\Models\Order;
use App\Models\Vendor\Shop;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

/** Read-only earnings from immutable order billing snapshots. Simulations are not real disbursements. */
class SettlementLedger
{
    public function simulationEnabled(): bool
    {
        return config('settlements.simulation_enabled') && app()->environment(['local','testing'])
            && str_starts_with((string) config('razorpay.key'), 'rzp_test_');
    }

    public function query(?int $shopId = null)
    {
        return DB::table('payment_billing_snapshots as b')
            ->join('orders as o', 'o.id', '=', 'b.order_id')
            ->join('shops as s', 's.id', '=', 'o.shop_id')
            ->leftJoin('settlement_simulations as t', 't.order_id', '=', 'o.id')
            ->leftJoin('route_test_transfers as rt','rt.order_id','=','o.id')
            ->where('b.requires_payout', true)->whereNull('o.deleted_at')
            ->when($shopId !== null, fn($q) => $q->where('o.shop_id', $shopId))
            ->select('o.id as order_id','o.order_number','o.shop_id','s.shop_name','s.account_status','s.vendor_type',
                'o.currency','o.status','o.payment_status','o.grand_total','o.paid_amount','o.refunded_amount','o.delivered_at','o.source',
                'b.billing_model','b.commission_paise','b.seller_paise','t.reference as simulation_reference','t.created_at as simulated_at','rt.reference as route_reference','rt.status as route_status','rt.settlement_status as route_settlement_status','rt.gateway_transfer_id as route_transfer_id','rt.gateway_settlement_id as route_settlement_id')
            ->selectRaw("EXISTS (SELECT 1 FROM order_payments p JOIN checkout_payment_attempts a ON a.id=p.checkout_attempt_id WHERE p.order_id=o.id AND a.financial_review=1) AS financial_review")
            ->selectRaw("EXISTS (SELECT 1 FROM payment_refunds r JOIN order_payments p ON p.id = r.order_payment_id WHERE p.order_id = o.id AND r.status IN ('submitting','unknown','pending')) AS refund_pending")
            ->selectRaw("EXISTS (SELECT 1 FROM exchange_requests e WHERE e.order_id = o.id AND e.status <> 'rejected') AS exchange_review")
            ->selectRaw("EXISTS (SELECT 1 FROM shop_profile_changes c WHERE c.shop_id = o.shop_id AND c.section = 'bank' AND c.status = 'pending') AS bank_review");
    }

    public function paise($value): int { return (int) round((float) $value * 100); }

    public function eligibleAt(object $row): ?Carbon
    {
        return $row->delivered_at ? Carbon::parse($row->delivered_at)->addDays((int) config('settlements.eligibility_days')) : null;
    }

    public function state(object $row): string
    {
        if ($row->currency !== 'INR' || $row->vendor_type !== 'third_party' || $row->account_status !== 'verified') return 'Review';
        if ($row->source === 'exchange' || ($row->financial_review ?? false) || $row->refund_pending || $row->exchange_review || $row->bank_review || $this->paise($row->refunded_amount) > 0) return 'Review';
        if ($row->status === 'cancelled' || $row->payment_status === 'refunded') return 'Cancelled / refunded';
        if ($row->payment_status !== 'paid' || $this->paise($row->paid_amount) !== $this->paise($row->grand_total)) return 'Awaiting payment';
        if ((int)$row->seller_paise + (int)$row->commission_paise !== $this->paise($row->grand_total)) return 'Review';
        if ($row->status !== 'delivered' || !$this->eligibleAt($row) || $this->eligibleAt($row)->isFuture()) return 'Pending eligibility';
        if (!empty($row->simulation_reference)) return 'Simulated only';
        if (!empty($row->route_reference)) return 'Route test recorded';
        return 'Eligible for review';
    }

    public function simulate(Order $order, int $admin): void
    {
        abort_unless($this->simulationEnabled(), 403, 'Settlement simulation is disabled.');
        DB::transaction(function () use ($order, $admin) {
            $o = Order::lockForUpdate()->findOrFail($order->id);
            $shop = Shop::lockForUpdate()->findOrFail($o->shop_id);
            $row = $this->query()->where('o.id', $o->id)->first();
            abort_unless($row && $this->state($row) === 'Eligible for review' && !$row->simulation_reference && !$row->route_reference && (int)$row->seller_paise > 0, 409, 'Order is not eligible or was already simulated.');
            $bank = $shop->bankInfo()->first();
            abort_unless($bank && filled($bank->account_number) && filled($bank->ifsc_code) && filled($bank->account_holder_name), 422, 'Bank profile is incomplete.');
            // A simulation requires reviewed bank proof; it never asserts provider KYC approval.
            abort_unless($shop->documents()->whereIn('document_type',['cancelled_cheque','bank_statement'])->where('verification_status','verified')->exists(), 422, 'Bank proof has not been verified.');
            DB::table('settlement_simulations')->insert([
                'order_id'=>$o->id,'shop_id'=>$o->shop_id,'admin_id'=>$admin,'reference'=>(string)Str::uuid(),
                'gross_paise'=>$this->paise($row->grand_total),'commission_paise'=>$row->commission_paise,'seller_paise'=>$row->seller_paise,
                'billing_model'=>$row->billing_model,'eligible_at'=>$this->eligibleAt($row),'created_at'=>now(),
            ]);
            app(BusinessAlerts::class)->owner((int)$o->shop_id,'Settlement simulated','A test settlement was recorded for order '.$o->order_number.'. No money was transferred.','simulation:'.$o->id);
        }, 3);
    }
}
