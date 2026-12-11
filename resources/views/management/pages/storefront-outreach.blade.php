@extends('management.layouts.app')
@section('title',config('storefront.enabled') ? 'Newsletter campaigns and delivery' : 'Delivery Rules')
@section('content')
<div class="page-content"><div class="page-container" data-panel-ajax-region="update3-storefront-outreach">
@include('management.partials.page-heading',['heading'=>config('storefront.enabled') ? 'Newsletter campaigns and delivery' : 'Delivery Rules','description'=>'Configure PIN code estimates and delivery restrictions.'])
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if(config('storefront.enabled'))
<div class="card"><div class="card-body"><h4>Newsletter campaigns</h4><p>{{ $confirmed }} confirmed active subscribers. Delivery {{ config('storefront_campaigns.enabled')?'enabled':'disabled' }}. Times use {{ config('app.timezone') }}. Only subscribers already confirmed at scheduling and still subscribed at delivery qualify.</p>
<form data-panel-ajax-mutation method="POST" action="{{ route('admin.storefront-outreach.campaign') }}">@csrf
<label class="form-label" for="subject">Subject</label><input class="form-control mb-3" id="subject" name="subject" maxlength="150" required value="{{ old('subject') }}">
<label class="form-label" for="body">Message (plain text)</label><textarea class="form-control mb-3" id="body" name="body" rows="6" maxlength="20000" required>{{ old('body') }}</textarea>
<label class="form-label" for="scheduled_at">Send after</label><input class="form-control mb-3" type="datetime-local" id="scheduled_at" name="scheduled_at" required>
<label><input type="checkbox" name="confirm" value="1" required> Confirm sending to eligible subscribers. Include your business identity and contact details in the message.</label><div class="mt-3"><button class="btn btn-primary">Schedule campaign</button></div></form>
<div class="table-responsive mt-4"><table class="table"><thead><tr><th>Subject</th><th>Scheduled</th><th>Status</th><th>Sent / failed / claimed</th><th>Action</th></tr></thead><tbody>@foreach($campaigns as $c)<tr><td>{{ $c->subject }}</td><td>{{ $c->scheduled_at }}</td><td>{{ $c->status }}</td><td>{{ $c->sent }} / {{ $c->failed }} / {{ $c->uncertain }}</td><td>@if($c->status==='scheduled')<form data-panel-ajax-mutation method="POST" action="{{ route('admin.storefront-outreach.cancel',$c->id) }}">@csrf<button class="btn btn-sm btn-outline-danger">Cancel</button></form>@endif</td></tr>@endforeach</tbody></table></div>{{ $campaigns->withQueryString()->links('pagination::bootstrap-5') }}</div></div>
@endif
<div class="card"><div class="card-body"><h4>Vendor delivery permissions</h4>
<p>Enable or disable vendor-managed rules per shop. Disabling a shop retains its custom rules but ignores them in estimates.</p>
<form method="POST" data-panel-ajax-mutation action="{{ route('admin.storefront-outreach.vendor-delivery') }}" class="row g-2">
@csrf
<div class="col-md-4"><label>Shop ID</label><input name="shop_id" type="number" min="1" required class="form-control"></div>
<div class="col-md-4"><label>Permission</label><select name="enabled" class="form-select"><option value="1">Enable</option><option value="0">Disable</option></select></div>
<div class="col-md-4 align-self-end"><button class="btn btn-primary">Save permission</button></div>
</form>
<div class="table-responsive mt-3"><table class="table"><thead><tr><th>Shop</th><th>Rule</th><th>Status</th><th>Days</th><th>Permission</th></tr></thead><tbody>
@foreach($vendorRules as $rule)
<tr><td>{{ $rule->shop_name }} (#{{ $rule->shop_id }})</td><td>{{ $rule->pattern }}</td><td>{{ $rule->serviceable ? 'Estimate' : 'Restricted' }}</td><td>{{ $rule->min_days }}–{{ $rule->max_days }}</td><td>{{ $rule->vendor_delivery_enabled ? 'Enabled' : 'Disabled' }}</td></tr>
@endforeach
</tbody></table></div>{{ $vendorRules->withQueryString()->links('pagination::bootstrap-5') }}
</div></div>
<div class="card"><div class="card-body"><h4>Default and shop delivery policies</h4>
<p>Estimates are indicative, not confirmed courier serviceability. Shop ID 0 means marketplace-wide. Use a six-digit PIN, prefix such as 143*, or one of default, same_district, same_state, other_state. Restricted destination rules take precedence. Remove a fallback to disable it; reseeding restores missing standard policies.</p>
<form data-panel-ajax-mutation method="POST" action="{{ route('admin.storefront-outreach.rule') }}" class="row g-2">@csrf
<input type="hidden" name="policy" value="1">
<div class="col-md-2"><label for="policy-shop">Shop ID</label><input id="policy-shop" name="shop_id" type="number" min="0" value="0" required class="form-control"></div>
<div class="col-md-3"><label for="policy-pattern">Rule</label><input id="policy-pattern" name="pattern" value="default" required class="form-control" maxlength="20"></div>
<div class="col-md-2"><label for="policy-service">Status</label><select id="policy-service" name="serviceable" class="form-select"><option value="1">Estimate</option><option value="0">Restricted</option></select></div>
<div class="col-md-2"><label for="policy-min">Min days</label><input id="policy-min" name="min_days" type="number" min="0" max="90" required class="form-control"></div>
<div class="col-md-2"><label for="policy-max">Max days</label><input id="policy-max" name="max_days" type="number" min="0" max="90" required class="form-control"></div>
<div class="col-md-1 align-self-end"><button class="btn btn-primary">Save</button></div></form>
<div class="table-responsive mt-3"><table class="table"><thead><tr><th>Scope</th><th>Rule</th><th>Status</th><th>Days</th><th>Action</th></tr></thead><tbody>
@foreach($policies as $policy)
<tr><td>{{ $policy->shop_id ?: 'Marketplace' }}</td><td>{{ $policy->pattern }}</td><td>{{ $policy->serviceable ? 'Estimate' : 'Restricted' }}</td><td>{{ $policy->min_days }}–{{ $policy->max_days }}</td><td><form data-panel-ajax-mutation method="POST" action="{{ route('admin.storefront-outreach.delete-rule',$policy->id) }}">@csrf @method('DELETE')<input type="hidden" name="policy" value="1"><button class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr>
@endforeach
</tbody></table></div>{{ $policies->withQueryString()->links('pagination::bootstrap-5') }}</div></div>
<div class="card"><div class="card-body"><h4>PIN code delivery estimates</h4><p>Enter actual serviceable PIN codes and calendar-day estimates. Unknown PIN codes remain unconfirmed. These rules are checked during checkout; they do not change shipping fees.</p><form data-panel-ajax-mutation class="row g-2" method="POST" action="{{ route('admin.storefront-outreach.rule') }}">@csrf<div class="col-md-3"><label for="pin">PIN code</label><input class="form-control" id="pin" name="pin" pattern="[1-9][0-9]{5}" maxlength="6" required></div><div class="col-md-3"><label for="serviceable">Serviceable</label><select class="form-select" id="serviceable" name="serviceable"><option value="1">Yes</option><option value="0">No</option></select></div><div class="col-md-2"><label for="min_days">Minimum days</label><input type="number" class="form-control" id="min_days" name="min_days" min="0" max="90" required></div><div class="col-md-2"><label for="max_days">Maximum days</label><input type="number" class="form-control" id="max_days" name="max_days" min="0" max="90" required></div><div class="col-md-2 align-self-end"><button class="btn btn-primary">Save rule</button></div></form><div class="table-responsive mt-4"><table class="table"><thead><tr><th>PIN</th><th>Serviceable</th><th>Days</th><th>Action</th></tr></thead><tbody>@foreach($rules as $r)<tr><td>{{ $r->pin }}</td><td>{{ $r->serviceable?'Yes':'No' }}</td><td>{{ $r->min_days }}–{{ $r->max_days }}</td><td><form data-panel-ajax-mutation method="POST" action="{{ route('admin.storefront-outreach.delete-rule',$r->id) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr>@endforeach</tbody></table></div>{{ $rules->withQueryString()->links('pagination::bootstrap-5') }}</div></div></div></div>
@endsection
