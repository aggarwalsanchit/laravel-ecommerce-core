<div class="card"><div class="card-body">
<h5>Delivery estimates</h5>
<p class="text-muted">Pickup PIN: {{ $shop->shop_postal_code ?: 'Not configured' }}. Update the verified business profile to change it. Estimates are not carrier guarantees.</p>
@if(!$shop->vendor_delivery_enabled)
<p>Marketplace delivery rules apply. Contact the admin to enable shop-managed estimates.</p>
@else
<p>Admin rules and restrictions take priority. Remove a custom rule to inherit the applicable marketplace estimate.</p>
<form data-panel-ajax-mutation method="POST" action="{{ route('vendor.settings.delivery.save') }}" class="row g-2">
@csrf
<input type="hidden" name="action" value="save">
<div class="col-md-4"><label class="form-label">Rule</label><input name="pattern" class="form-control" required placeholder="same_state, default, 143*" maxlength="20"></div>
<div class="col-md-2"><label class="form-label">Status</label><select name="serviceable" class="form-select"><option value="1">Estimate</option><option value="0">Restricted</option></select></div>
<div class="col-md-2"><label class="form-label">Min days</label><input name="min_days" type="number" min="0" max="90" required class="form-control"></div>
<div class="col-md-2"><label class="form-label">Max days</label><input name="max_days" type="number" min="0" max="90" required class="form-control"></div>
<div class="col-md-2 align-self-end"><button class="btn btn-primary">Save rule</button></div>
</form>
<p class="text-muted mt-2">Supported: default, same_district, same_state, other_state, exact six-digit PIN or prefix.</p>
<div class="table-responsive"><table class="table"><thead><tr><th>Rule</th><th>Status</th><th>Days</th><th>Action</th></tr></thead><tbody>
@forelse($deliveryRules as $rule)
<tr><td>{{ $rule->pattern }}</td><td>{{ $rule->serviceable ? 'Estimate' : 'Restricted' }}</td><td>{{ $rule->min_days }}–{{ $rule->max_days }}</td><td><form method="POST" data-panel-ajax-mutation action="{{ route('vendor.settings.delivery.save') }}">@csrf<input type="hidden" name="action" value="remove"><input type="hidden" name="pattern" value="{{ $rule->pattern }}"><button class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr>
@empty
<tr><td colspan="4">No custom rules.</td></tr>
@endforelse
</tbody></table></div>
@endif
</div></div>
