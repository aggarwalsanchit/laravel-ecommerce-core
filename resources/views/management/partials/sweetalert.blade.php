@php
    $panelFlashes = [];
    foreach (['success','error','warning','info'] as $kind) {
        if (is_string(session($kind)) && session($kind) !== '') $panelFlashes[] = ['icon'=>$kind, 'title'=>ucfirst($kind), 'text'=>session($kind)];
    }
@endphp
@if($panelFlashes)
<div hidden data-panel-flashes="{{ json_encode($panelFlashes, JSON_THROW_ON_ERROR) }}"></div>
@endif
