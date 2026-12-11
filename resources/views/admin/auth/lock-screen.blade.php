@extends('management.layouts.auth')
@section('title', 'Lock Screen')
@section('content')
<div class="auth-bg d-flex min-vh-100 justify-content-center align-items-center">
    <div class="row g-0 justify-content-center w-100 m-3">
        <div class="col-xl-4 col-lg-5 col-md-6">
            <div class="card text-center p-4 mb-0">
                <div class="mb-3"><i class="ti ti-lock-square-rounded fs-24"></i></div>
                <h4 class="fw-semibold mb-2">Screen locked</h4>
                <p class="text-muted mb-3">{{ $admin->name }} — Enter your password to unlock the admin panel.</p>
                <form method="POST" action="{{ route('admin.lock-screen.unlock') }}" class="text-start mb-3">
                    @csrf
                    <label for="unlock-password" class="form-label">Password</label>
                    <input type="password" name="password" id="unlock-password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" required autofocus>
                    @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    <button type="submit" class="btn btn-primary w-100 mt-3">Unlock</button>
                </form>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-link">Sign out</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
