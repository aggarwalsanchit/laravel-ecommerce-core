@php
$tag = $tag ?? null;
$prefix = $prefix ?? 'tag';
@endphp
<div class="row g-2 align-items-end">
<div class="col-md-4"><label class="form-label" for="{{ $prefix }}-name">Tag name</label><input class="form-control" id="{{ $prefix }}-name" name="name" value="{{ $tag->name ?? '' }}" maxlength="30" placeholder="Festive Special" required></div>
<div class="col-md-2"><label class="form-label" for="{{ $prefix }}-bg">Background</label><input class="form-control form-control-color w-100" type="color" id="{{ $prefix }}-bg" name="background_color" value="{{ \App\Services\StorefrontProductTags::hex($tag->background_color ?? '#8809E3','#8809E3') }}" required></div>
<div class="col-md-2"><label class="form-label" for="{{ $prefix }}-text">Text color</label><input class="form-control form-control-color w-100" type="color" id="{{ $prefix }}-text" name="text_color" value="{{ \App\Services\StorefrontProductTags::hex($tag->text_color ?? '#FFFFFF','#FFFFFF') }}" required></div>
<div class="col-md-2"><label class="form-label" for="{{ $prefix }}-order">Priority</label><input class="form-control" type="number" name="sort_order" id="{{ $prefix }}-order" min="0" max="65535" value="{{ $tag->sort_order ?? 100 }}" required></div>
<div class="col-md-2"><label class="form-label" for="{{ $prefix }}-active">Status</label><select class="form-select" name="is_active" id="{{ $prefix }}-active"><option value="1" @selected($tag->is_active ?? true)>Active</option><option value="0" @selected(isset($tag) && !$tag->is_active)>Disabled</option></select></div>
</div>
