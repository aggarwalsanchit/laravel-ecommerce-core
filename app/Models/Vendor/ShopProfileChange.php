<?php
namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class ShopProfileChange extends Model
{
    protected $fillable = ['shop_id','vendor_id','section','status','previous_values','proposed_values','review_notes','reviewed_by','reviewed_at'];
    protected $casts = ['previous_values'=>'encrypted:array','proposed_values'=>'encrypted:array','reviewed_at'=>'datetime'];
    protected $hidden = ['previous_values','proposed_values'];

    public static function fields(string $section): array
    {
        return match($section) {
            'tax' => ['gst_number','gst_type','gst_registration_date','pan_number','pan_holder_name','vat_number','ein_number','tax_id','business_registration_number','business_license_number','business_registration_date'],
            'bank' => ['account_holder_name','account_number','bank_name','bank_branch','ifsc_code','swift_code','routing_number','iban_number','bank_address','upi_id','paypal_email','stripe_account_id','razorpay_account_id'],
            default => throw new \InvalidArgumentException('Invalid profile section'),
        };
    }
    public static function snapshot(Shop $shop, string $section): array
    {
        $record = $section === 'tax' ? $shop->taxInfo()->first() : $shop->bankInfo()->first();
        $values = [];
        foreach (self::fields($section) as $field) {
            $value = $record?->$field;
            $values[$field] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : ($value === null || $value === '' ? null : (string)$value);
        }
        return $values;
    }
    // Call only while holding the shop row lock.
    public static function submit(Shop $shop, int $vendorId, string $section, array $data): string
    {
        $before = self::snapshot($shop, $section);
        $after = [];
        foreach (self::fields($section) as $field) $after[$field] = isset($data[$field]) && $data[$field] !== '' ? (string)$data[$field] : null;
        if ($before === $after) return 'No changes to submit.';
        if (self::where('shop_id',$shop->id)->where('section',$section)->where('status','pending')->exists()) {
            throw ValidationException::withMessages(['tab'=>'A request for this section is already awaiting review.']);
        }
        self::create(['shop_id'=>$shop->id,'vendor_id'=>$vendorId,'section'=>$section,'status'=>'pending','previous_values'=>$before,'proposed_values'=>$after]);
        app(\App\Services\BusinessAlerts::class)->vendorReview((int)$shop->id, $section === 'bank' ? 'Bank details awaiting review' : 'Tax details awaiting review', "Shop #{$shop->id} ({$shop->shop_name}) submitted a {$section} information change request.");
        return 'Change request submitted. Existing verified details remain active until admin approval.';
    }
}
