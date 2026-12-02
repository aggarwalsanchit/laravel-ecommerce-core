<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CheckoutPaymentAttempt extends Model {
 protected $table='checkout_payment_attempts';
 public $incrementing=false;
 protected $keyType='string';
 protected $guarded=['*'];
 protected $hidden=['payload'];
}
