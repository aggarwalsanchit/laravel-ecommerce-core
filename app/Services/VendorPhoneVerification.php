<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class VendorPhoneVerification {
    public static function number($code, $phone): string {
        return '+'.ltrim(trim((string)$code), '+').trim((string)$phone);
    }
    public static function digest(string $phone): string {
        return hash_hmac('sha256', $phone, (string)config('app.key'));
    }
    public static function verified(int $shop, string $phone): bool {
        if (!config('vendor_phone.enabled')) return false;
        return DB::table('vendor_phone_verifications')->where('shop_id',$shop)->where('phone_digest',self::digest($phone))->exists();
    }
    public static function enforce($shop): void {
        if (config('vendor_phone.enabled') && config('vendor_phone.required') && !self::verified((int)$shop->id,self::number($shop->shop_phone_code,$shop->shop_phone))) {
            throw ValidationException::withMessages(['shop_phone'=>'Shop mobile ownership verification is required before approval.']);
        }
    }
    public static function reserve(): bool {
        // UTC date; provider billing reset can differ. This is an application attempt cap, not a billing guarantee.
        $day = now('UTC')->toDateString();
        return DB::transaction(function () use ($day) {
            DB::table('vendor_phone_daily_usage')->insertOrIgnore(['usage_date'=>$day,'attempts'=>0]);
            $row = DB::table('vendor_phone_daily_usage')->where('usage_date',$day)->lockForUpdate()->first();
            if ($row->attempts >= config('vendor_phone.daily_limit')) return false;
            DB::table('vendor_phone_daily_usage')->where('usage_date',$day)->increment('attempts');
            return true;
        });
    }
}
