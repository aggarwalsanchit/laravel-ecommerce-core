{{-- resources/views/management/partials/scripts.blade.php --}}

<!-- Vendor js -->
<script src="{{ asset('adminpanel/assets/js/vendor.min.js') }}"></script>

<!-- App js -->
<script src="{{ asset('adminpanel/assets/js/app.js') }}"></script>

<!-- jQuery 3.7.1 is already included in vendor.min.js; do not replace it. -->

<!-- Other global scripts -->
<script>
    // Global AJAX setup
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    // Tooltips and popovers are initialized once by the existing theme app.js.
</script>
