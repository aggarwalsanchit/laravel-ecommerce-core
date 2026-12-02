@extends('management.layouts.app')
@section('title','Dashboard')
@section('content')
<div class="page-content"><div class="page-container">
    @include('management.partials.page-heading', ['heading'=>'Dashboard','description'=>'Overview of marketplace operations and recent activity.'])
    @include('management.partials.live-dashboard', ['dashboardPanel'=>'admin'])
</div></div>
@endsection
