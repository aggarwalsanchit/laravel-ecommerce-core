@php
    $headingGuard = request()->is('marketplace', 'marketplace/*') ? 'vendor' : 'admin';
    $headingActor = auth($headingGuard)->user();
    $headingRoute = $headingGuard . '.dashboard';
@endphp
<div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
    <div class="flex-grow-1">
        <h4 class="fs-18 text-uppercase fw-bold mb-0">{{ $heading }}</h4>
        @if(!empty($description))<p class="text-muted mb-0">{{ $description }}</p>@endif
    </div>
    @if(!request()->routeIs($headingRoute))
    <div class="text-end"><ol class="breadcrumb m-0 py-0">
        @if($headingActor?->can('view_dashboard'))<li class="breadcrumb-item"><a href="{{ route($headingRoute) }}">Dashboard</a></li>@endif
        <li class="breadcrumb-item active" aria-current="page">{{ $heading }}</li>
    </ol></div>
    @endif
</div>
