@php
    $panelFlashes = [];
    foreach (['success','error','warning','info'] as $kind) {
        if (is_string(session($kind)) && session($kind) !== '') $panelFlashes[] = ['icon'=>$kind, 'title'=>ucfirst($kind), 'text'=>session($kind)];
    }
@endphp
@if($panelFlashes)
<script>
document.addEventListener('DOMContentLoaded', async function () {
    if (!window.Swal) return;
    for (const message of @js($panelFlashes)) {
        await Swal.fire({...message, toast:true, position:'top-end', timer:4000, timerProgressBar:true, showConfirmButton:false, showCloseButton:true});
    }
});
</script>
@endif
