
<label for="payment_method">Payment method</label><select id="payment_method" name="payment_method" required>
<option value="">Choose a payment method</option>
@if($codAvailable)<option value="cod" @selected(old('payment_method', $codAvailable ? 'cod' : 'razorpay') === 'cod')>Cash on delivery</option>@endif
@if($onlineAvailable)<option value="razorpay" @selected(old('payment_method', $codAvailable ? 'cod' : 'razorpay') === 'razorpay')>Razorpay — secure online payment</option>@endif
</select>
@if(!$codAvailable && !$onlineAvailable)<div class="checkout-message error" role="alert">No payment method is available for this cart. Review your cart or contact support.</div>@endif
<div class="checkout-message" id="payment-guidance">Online orders are created only after verified payment. Cash on delivery orders are placed immediately.</div>
@if(collect($lines)->pluck('product.shop_id')->unique()->count()>1)<p class="checkout-muted">{{ $onlineAvailable ? 'One test payment covers all shops. A separate order is created for each shop after payment verification.' : 'Combined online payments are unavailable for this cart.' }}</p>@endif
<script>
document.addEventListener('DOMContentLoaded',()=>{const select=document.getElementById('payment_method'), msg=document.getElementById('payment-guidance'), btn=document.getElementById('checkout-submit');function update(){const online=select.value==='razorpay';msg.hidden=!select.value;msg.textContent=online?'Continue to secure Razorpay payment. Your order is created after payment is verified.':'Cash on delivery: pay when the order is delivered.';if(btn)btn.textContent=online?'Continue to secure payment':'Place order';}select.addEventListener('change',update);update();});
</script>
