<!DOCTYPE html>
<html lang="en">

<head>
    @include('management.partials.head')
    @include('management.partials.panel-loader-head')
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/panel-consistency.css') }}?v=5">
</head>

<body>
    <a class="panel-skip" href="#panel-main">Skip to content</a>
    @include('management.partials.panel-loader')
    @include('management.partials.side_menu')
    @include('management.partials.header')
    @include('management.partials.searchModal')

    <main id="panel-main" tabindex="-1">
        @php($emailPanel = request()->routeIs('admin.*') ? 'admin' : 'vendor')
        @php($emailActor = auth($emailPanel)->user())
        @if($emailActor && !$emailActor->email_verified_at)
            <div class="mx-3 mt-3 alert alert-warning d-flex flex-wrap align-items-center gap-2" role="status">
                <span class="flex-grow-1">Verify your email to receive transactional notifications.</span>
                <form method="POST" action="{{ route($emailPanel.'.email.send') }}">@csrf<button type="submit" class="btn btn-sm btn-primary">Send verification email</button></form>
            </div>
        @endif
        @yield('content')
    </main>

    @include('management.partials.footer')
    </div> {{-- .wrapper opened by side_menu --}}
    @include('management.partials.scripts')

    {{-- SweetAlert --}}
    <script src="{{ asset('adminpanel/assets/vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
    @include('management.partials.sweetalert')
    <script src="{{ asset('adminpanel/assets/js/panel-ui.js') }}?v=5" defer></script>
    @stack('scripts')
</body>

</html>
