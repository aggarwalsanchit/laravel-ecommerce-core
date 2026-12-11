<!DOCTYPE html>
<html lang="en">

<head>
    @include('management.partials.head')
    @include('management.partials.panel-loader-head')
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/panel-ajax.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/panel-consistency.css') }}?v=7.5-separated-search">
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/panel-compact-tables.css') }}?v=5-product-drawer">
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/panel-static-utilities.css') }}?v=e673afc98b">
</head>

<body class="{{ request()->routeIs('admin.*') ? 'panel-admin' : 'panel-vendor' }}">
    <a class="panel-skip" href="#panel-main">Skip to content</a>
    @include('management.partials.panel-loader')
    @include('management.partials.side_menu')
    @include('management.partials.header')
    @include('management.partials.searchModal')

    <main id="panel-main" tabindex="-1">
        @php $emailPanel = request()->routeIs('admin.*') ? 'admin' : 'vendor'; @endphp
        @php $emailActor = auth($emailPanel)->user(); @endphp
        @if($emailActor && !$emailActor->email_verified_at)
            <div class="page-content panel-verification-region">
                <div class="page-container">
                    <div class="alert alert-warning panel-verification-banner mb-0" role="status">
                        <div class="panel-verification-message">
                            <i class="ti ti-mail-exclamation fs-20" aria-hidden="true"></i>
                            <div class="panel-verification-copy">
                                <strong class="d-block">Verify your email address</strong>
                                <span>Verify your email to receive transactional notifications.</span>
                            </div>
                        </div>
                        <form method="POST" action="{{ route($emailPanel.'.email.send') }}" class="panel-verification-action">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-primary">Send verification email</button>
                        </form>
                    </div>
                </div>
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
    <script src="{{ asset('adminpanel/assets/js/panel-row-actions.js') }}?v=cda522d35f57" defer></script>
    <script src="{{ asset('adminpanel/assets/js/panel-notifications.js') }}?v=4-update2-final" defer></script>
    <script src="{{ asset('adminpanel/assets/js/panel-ajax.js') }}?v=15cd1db2c714" defer></script>
    <script src="{{ asset('adminpanel/assets/js/panel-phase1.js') }}?v=fb1668336aa8"></script>
    @stack('scripts')
    <script src="{{ asset('adminpanel/assets/js/panel-compact-tables.js') }}?v=648df5c9c33b" data-panel-scope="{{ $emailPanel . ':' . ($emailActor?->getAuthIdentifier() ?? 'guest') . ':' . (request()->route()?->getName() ?? request()->path()) }}" defer></script>
</body>

</html>
