<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class StorefrontDeliveryEstimate {
    public function __construct(private IndianPostalLookup $postal) {}
    public function estimate(string $pin, int $shopId = 0, ?string $origin = null, int $preparation = 0): string {
        return $this->decision($pin,$shopId,$origin,$preparation)['message'];
    }
    /** A display estimate is not proof of carrier serviceability. */
    public function decision(string $pin, int $shopId = 0, ?string $origin = null, int $preparation = 0): array {
        $result = static fn(string $status,string $message) => ['status'=>$status,'message'=>$message];
        if (!preg_match('/^[1-9][0-9]{5}$/D',$pin)) return $result('invalid','Enter a valid 6-digit Indian PIN code.');
        $exact = DB::table('storefront_delivery_rules')->where('pin', $pin)->first();
        $policies = DB::table('storefront_delivery_policies')->whereIn('shop_id', array_unique([0,$shopId]))->get();
        $vendorRules = collect();
        $preparation = max(0, min(90, $preparation));
        if ($shopId && \Illuminate\Support\Facades\Schema::hasTable('storefront_vendor_delivery_policies') && DB::table('shops')->where('id',$shopId)->value('vendor_delivery_enabled')) {
            $vendorRules = DB::table('storefront_vendor_delivery_policies')->where('shop_id',$shopId)->get();
        }
        $matches = $policies->filter(fn($r) => $r->pattern === $pin || (str_ends_with($r->pattern,'*') && str_starts_with($pin, substr($r->pattern,0,-1))));
        $blocked = 'This PIN code is marked unserviceable in our delivery directory.';
        // A restricted explicit destination always wins over a positive estimate.
        if (($exact && !$exact->serviceable) || $matches->contains(fn($r)=>!$r->serviceable)) return $result('blocked',$blocked);
        $choose = fn($scope) => $matches->where('shop_id',$scope)->sortByDesc(fn($r)=>strlen(rtrim($r->pattern,'*')))->first();
        $vendorMatches = $vendorRules->filter(fn($r) => $r->pattern === $pin || (str_ends_with($r->pattern,'*') && str_starts_with($pin,substr($r->pattern,0,-1))));
        if ($vendorMatches->contains(fn($r)=>!$r->serviceable)) return $result('blocked',$blocked);
        $rule = ($shopId ? $choose($shopId) : null) ?? $exact ?? $choose(0) ?? $vendorMatches->sortByDesc(fn($r)=>strlen(rtrim($r->pattern,'*')))->first();
        $explicit = $rule;
        $destination = $this->postal->lookup($pin);
        if (($destination['status'] ?? '') === 'invalid') return $result('invalid','PIN code not found in the postal directory.');
        $valid = ($destination['status'] ?? '') === 'valid';
        $geo = null;
        if ($valid && $origin && preg_match('/^[1-9][0-9]{5}$/D',$origin)) {
            $source = $origin === $pin ? $destination : $this->postal->lookup($origin);
            if (($source['status'] ?? '') === 'valid') {
                $norm = fn($names)=>array_map([IndianPostalLookup::class,'normalize'],$names);
                $sameState = array_intersect($norm($source['states']??[]),$norm($destination['states']??[]));
                $sameDistrict = array_intersect($norm($source['districts']??[]),$norm($destination['districts']??[]));
                $geo = $sameState ? ($sameDistrict ? 'same_district' : 'same_state') : 'other_state';
            }
        }
        $get = fn($scope,$pattern)=>$policies->where('shop_id',$scope)->firstWhere('pattern',$pattern);
        if ($geo && (($g=$get(0,$geo)) && !$g->serviceable || ($shopId && ($s=$get($shopId,$geo)) && !$s->serviceable))) return $result('blocked',$blocked);
        $adminDefault = $get(0,'default'); $shopDefault = $shopId ? $get($shopId,'default') : null;
        $vendorGeo = $geo ? $vendorRules->firstWhere('pattern',$geo) : null;
        $vendorDefault = $vendorRules->firstWhere('pattern','default');
        foreach ([$adminDefault,$shopDefault,$vendorGeo,$vendorDefault] as $restriction) if ($restriction && !$restriction->serviceable) return $result('blocked',$blocked);
        // Unknown geography must not bypass a configured geographic restriction.
        if (!$geo && $policies->concat($vendorRules)->contains(fn($r)=>in_array($r->pattern,['same_district','same_state','other_state'],true) && !$r->serviceable)) return $result('unverified','Delivery restrictions cannot be verified for this PIN code. Please contact support.');
        if ($explicit) return $result($valid?'allowed':'unverified',$this->message($explicit, false, $preparation).(!$valid?' Postal PIN verification unavailable.':''));
        $rule = ($shopId && $geo ? $get($shopId,$geo) : null) ?? $shopDefault ?? $vendorGeo ?? $vendorDefault ?? ($geo ? $get(0,$geo) : null) ?? $adminDefault;
        if (!$rule) return $result('unconfigured','Delivery estimate unavailable for this PIN code.');
        if (!$rule->serviceable) return $result('blocked',$blocked);
        $location = $valid ? implode(', ',array_unique(array_merge($destination['districts']??[], $destination['states']??[]))) : '';
        return $result($valid?'allowed':'unverified',$this->message($rule,true,$preparation).($location ? ' '.$location.'.' : (!$valid ? ' Postal PIN verification unavailable.' : '')));
    }
    private function message(object $rule, bool $indicative, int $preparation): string {
        return ($indicative ? 'Indicative delivery estimate: ' : 'Estimated delivery: ').($rule->min_days + $preparation).'–'.($rule->max_days + $preparation).' calendar days.'.($preparation ? ' Includes '.$preparation.' preparation days.' : '').' Subject to seller and carrier confirmation.';
    }
}
