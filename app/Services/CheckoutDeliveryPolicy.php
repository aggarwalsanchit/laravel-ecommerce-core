<?php
namespace App\Services;
use App\Models\Vendor\Shop;
use Illuminate\Validation\ValidationException;
final class CheckoutDeliveryPolicy {
 public function __construct(private StorefrontDeliveryEstimate $delivery) {}
 public function assertAllowed(object $address, Shop $shop): void {
  $country = trim((string)($address->country->name ?? ''));
  $pin = trim((string)($address->postal_code ?? ''));
  if (strcasecmp($country,'India')!==0) $this->reject('Delivery is currently available only within India.');
  $decision=$this->delivery->decision($pin,(int)$shop->id,$shop->shop_postal_code);
  if ($decision['status']!=='allowed') {
   $message=match($decision['status']) {
    'blocked'=>'Delivery is restricted for this shipping PIN code.',
    'invalid'=>'Please enter a valid Indian shipping PIN code.',
    default=>'Delivery eligibility could not be confirmed. Please check your shipping address or contact support.',
   };
   $this->reject($message.' Shop: '.$shop->shop_name);
  }
 }
 private function reject(string $message): never {throw ValidationException::withMessages(['cart'=>$message]);}
}
