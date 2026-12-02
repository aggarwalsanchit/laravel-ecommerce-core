@extends('management.layouts.app')
@section('title', 'Website Settings')
@section('content')
<div class="page-content"><div class="page-container">
    <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
        <div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">Website Settings</h4></div>
        <div class="text-end"><ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Website Settings</li></ol></div>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="card"><div class="card-body">
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.website-settings.update') }}" novalidate>
            @csrf
            @php
                $icons = ['Checkout'=>'shopping-cart','Receipt Branding'=>'file-text','General'=>'info-circle','Branding'=>'photo','Contact'=>'phone','Social media'=>'share','Footer'=>'layout-bottombar','SEO'=>'meta-tag','Media Settings'=>'photo'];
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
                                    @if($field === 'guest_checkout_enabled')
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
