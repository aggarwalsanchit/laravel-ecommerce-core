<!DOCTYPE html>
<html lang="en">

<head>
    @include('management.partials.head')
    @include('management.partials.panel-loader-head')

    {{-- Page-specific CSS --}}
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/panel-consistency.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/panel-static-utilities.css') }}?v=e673afc98b">
</head>

<body>
    <a class="panel-skip" href="#panel-main">Skip to content</a>
    @include('management.partials.panel-loader')

    <main id="panel-main" tabindex="-1">
        @yield('content')
    </main>

    @include('management.partials.scripts')

    {{-- Global JS --}}
    @stack('scripts')

</body>

</html>
