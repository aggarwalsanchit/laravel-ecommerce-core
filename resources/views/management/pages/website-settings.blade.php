@extends('management.layouts.app')
@section('title', 'Website Settings')
@section('content')
<div class="page-content"><div class="page-container" data-panel-ajax-region="update3-website-settings">
    <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
        <div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">Website Settings</h4></div>
        <div class="text-end"><ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Website Settings</li></ol></div>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="card"><div class="card-body">
        <form data-panel-ajax-mutation method="POST" enctype="multipart/form-data" action="{{ route('admin.website-settings.update') }}" novalidate>
            @csrf
            @php
                $icons = ['Delivery & Returns'=>'truck','Maps & Address'=>'map-pin','Storefront'=>'shopping-bag','Checkout'=>'shopping-cart','Receipt Branding'=>'file-text','General'=>'info-circle','Branding'=>'photo','Contact'=>'phone','Social media'=>'share','Footer'=>'layout-bottombar','SEO'=>'meta-tag','Media Settings'=>'photo'];
                $longFields = ['receipt_footer_text','footer_description','footer_copyright_text','seo_meta_description','seo_meta_keywords'];
                $activeGroup = 'General';
                foreach($groups as $group => $fields) {
                    if($errors->hasAny($group === 'Branding' ? array_merge($fields,$images) : $fields)) { $activeGroup = $group; break; }
                }
            @endphp
            <ul class="nav nav-tabs" role="tablist">
                @foreach($groups as $group=>$fields)
                    <li class="nav-item" role="presentation"><button class="nav-link @if($group === $activeGroup) active @endif" id="settings-tab-{{ $loop->index }}" data-bs-toggle="tab" data-bs-target="#settings-pane-{{ $loop->index }}" type="button" role="tab" aria-controls="settings-pane-{{ $loop->index }}" aria-selected="{{ $group === $activeGroup ? 'true' : 'false' }}"><i class="ti ti-{{ $icons[$group] }}"></i> {{ $group }}</button></li>
                @endforeach
            </ul>
            <div class="tab-content mt-3">
                @foreach($groups as $group=>$fields)
                    <div class="tab-pane fade @if($group === $activeGroup) show active @endif" id="settings-pane-{{ $loop->index }}" role="tabpanel" aria-labelledby="settings-tab-{{ $loop->index }}">
                        <div class="row">
                            @foreach($fields as $field)
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="{{ $field }}">{{ ucwords(str_replace('_',' ',$field)) }} @if($field === 'website_name')<span class="text-danger">*</span>@endif</label>
                                    @if($field === 'map_provider')
                                        <select class="form-select" name="{{ $field }}" id="{{ $field }}">
                                            @foreach(['none'=>'Manual address only','ola'=>'Ola Maps','google'=>'Google Maps'] as $key=>$label)
                                                <option value="{{ $key }}" @selected(old($field,$settings->$field ?? 'none') === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <small class="text-muted">Configure provider keys in .env. Map display quotas are separate.</small>
                                    @elseif($field === 'map_daily_limit')
                                        <input type="number" class="form-control" name="{{ $field }}" id="{{ $field }}" min="1" max="100" value="{{ old($field,$settings->$field ?? 100) }}" required>
                                        <small class="text-muted">Combined address lookup calls per day (India time).</small>
                                    @elseif($field === 'frontend_display_mode')
                                        <select class="form-select" name="{{ $field }}" id="{{ $field }}" required>
                                            <option value="coming_soon" @selected(old($field,$settings->$field ?? 'laravel') === 'coming_soon')>Coming Soon</option>
                                            @if(config('storefront.enabled'))<option value="storefront" @selected(old($field,$settings->$field ?? 'laravel') === 'storefront')>Ochaka Storefront</option>@endif
                                            <option value="laravel" @selected(old($field,$settings->$field ?? 'laravel') === 'laravel' || (!config('storefront.enabled') && old($field,$settings->$field ?? 'laravel') === 'storefront'))>Existing Laravel Frontend</option>
                                        </select>
                                        <small class="text-muted">Controls the main website homepage. Direct frontend URLs remain available for testing and existing customers.</small>
                                    @elseif($field === 'show_product_ratings')
                                        <input type="hidden" name="{{ $field }}" value="0">
                                        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="{{ $field }}" id="{{ $field }}" value="1" @checked(old($field,$settings->$field ?? false))><label class="form-check-label" for="{{ $field }}">Show ratings on product cards, quick view and comparison</label></div>
                                        <small class="text-muted">Hidden by default. Existing reviews and ratings are retained.</small>
                                    @elseif(in_array($field,['show_detail_ratings','show_detail_cart_activity'],true))
                                        <input type="hidden" name="{{ $field }}" value="0">
                                        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="{{ $field }}" id="{{ $field }}" value="1" @checked(old($field,$settings->$field ?? false))><label class="form-check-label" for="{{ $field }}">{{ $field === 'show_detail_ratings' ? 'Show stars, review count and reviews on product details' : 'Show recent cart activity on product details' }}</label></div>
                                    @elseif($field === 'detail_cart_activity_mode')
                                        <select class="form-select" name="{{ $field }}" id="{{ $field }}"><option value="actual" @selected(old($field,$settings->$field ?? 'actual')==='actual')>Actual data</option><option value="random" @selected(old($field,$settings->$field ?? 'actual')==='random')>Random (1–15) — labeled demo only</option></select>
                                        <small class="text-muted">Actual: distinct shopping sessions with an add-to-cart event in the last hour. Random: local/testing environments only, clearly labeled simulated activity. Production always uses actual data.</small>
                                    @elseif(in_array($field,['show_detail_description','show_detail_viewers'],true))
                                        <input type="hidden" name="{{ $field }}" value="0"><div class="form-check form-switch"><input type="checkbox" class="form-check-input" name="{{ $field }}" id="{{ $field }}" value="1" @checked(old($field,$settings->$field ?? false))><label class="form-check-label" for="{{ $field }}">{{ $field === 'show_detail_description' ? 'Show short description and highlights in the lower Description tab' : 'Enabled' }}</label></div>
                                    @elseif($field === 'detail_viewer_mode')
                                        <select class="form-select" name="{{ $field }}" id="{{ $field }}"><option value="actual" @selected(old($field,$settings->$field ?? 'actual')==='actual')>Actual recent sessions</option><option value="random" @selected(old($field,$settings->$field ?? 'actual')==='random')>Random demo (1–30)</option></select><small class="text-muted">10-minute cache. Demo only in local/testing; actual counts recent views, not concurrent viewers.</small>
                                    @elseif(in_array($field,['show_detail_delivery','show_detail_return','show_delivery_pin','show_detail_payment_methods'],true))
                                        <input type="hidden" name="{{ $field }}" value="0">
                                        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="{{ $field }}" id="{{ $field }}" value="1" @checked(old($field,$settings->$field ?? true))><label class="form-check-label" for="{{ $field }}">Show on product details</label></div>
                                    @elseif(in_array($field,['detail_delivery_text','detail_return_text'],true))
                                        <textarea class="form-control" name="{{ $field }}" id="{{ $field }}" maxlength="255" rows="3">{{ old($field,$settings->$field) }}</textarea><small class="text-muted">Enter your actual India delivery or return policy. Leave blank to hide the summary.</small>
                                    @elseif($field === 'detail_payment_icons')
                                        <input class="form-control" name="{{ $field }}" id="{{ $field }}" value="{{ old($field,$settings->$field) }}"><small class="text-muted">Comma separated, no spaces: visa,master-card,amex,discover,paypal. Only enter accepted methods.</small>
                                    @elseif($field === 'guest_checkout_enabled')
                                        <select class="form-select" name="{{ $field }}" id="{{ $field }}"><option value="1" @selected((string)old($field,(int)($settings->$field ?? true))==='1')>Enabled</option><option value="0" @selected((string)old($field,(int)($settings->$field ?? true))==='0')>Disabled — registered customers only</option></select><small class="text-muted">Existing payment attempts and guest order tracking remain accessible.</small>
                                    @elseif($group === 'Media Settings')
                                        <input type="number" class="form-control" id="{{ $field }}" name="{{ $field }}" value="{{ old($field,$settings->$field ?? \App\Services\MediaSettings::values()[$field]) }}" required>
                                        <small class="text-muted">{{ ['media_upload_mb'=>'1–10 MB global ceiling; smaller field and PHP limits still apply.','media_quality'=>'50–95 percent maximum WebP quality.','media_dimension'=>'800–4096 px maximum output dimension.'][$field] }}</small>
                                    @elseif(in_array($field,$longFields))
                                        <textarea class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" maxlength="2000" rows="3">{{ old($field,$settings->$field) }}</textarea>
                                    @else
                                        <input class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" value="{{ old($field,$settings->$field) }}" maxlength="{{ $field === 'website_name' ? 120 : 255 }}">
                                    @endif
                                    @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endforeach
                            @if($group === 'Branding')
                                @foreach($images as $field)
                                    <div class="col-md-6 mb-3"><label class="form-label" for="{{ $field }}">{{ ucwords(str_replace('_',' ',$field)) }}</label>
                                        @if($settings->$field)<div class="mb-2"><img class="img-thumbnail" width="120" src="{{ asset('storage/'.$settings->$field) }}" alt="Current {{ $field }}"></div>@endif
                                        <input class="form-control @error($field) is-invalid @enderror" type="file" id="{{ $field }}" name="{{ $field }}" accept="image/jpeg,image/png,image/webp">
                                        <small class="text-muted">JPEG, PNG or WebP. Max {{ \App\Services\MediaSettings::limit(2048) }} KB, 2048 × 2048. Leave blank to keep current image.</small>
                                        @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                @endforeach
                            @endif
                            @if($group === 'Footer')
                                <div class="col-md-6 mb-3"><input type="hidden" name="footer_show_social_icons" value="0"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="footer_show_social_icons" name="footer_show_social_icons" value="1" @checked(old('footer_show_social_icons',$settings->footer_show_social_icons ?? true))><label class="form-check-label" for="footer_show_social_icons">Show social links</label></div></div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <hr>
            <div class="row"><div class="col-md-6 mb-3"><label class="form-label" for="settings-password">Confirm administrator password</label><input class="form-control" id="settings-password" name="password" type="password" autocomplete="current-password" required></div></div>
            <button class="btn btn-primary" type="submit"><i class="ti ti-device-floppy me-1"></i> Save Website Settings</button>
        </form>
    </div></div>
</div></div>
@endsection
