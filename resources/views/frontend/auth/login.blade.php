@extends('frontend.layouts.app')

@section('title', 'Login')

@section('content')
    <div class="max-w-md mx-auto bg-white rounded-lg border p-6">
        <h1 class="text-xl font-bold mb-4">Login</h1>

        @if($errors->any())
            <div class="bg-red-100 text-red-800 px-3 py-2 rounded mb-4 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('frontend.login.submit') }}" class="space-y-4">
            @csrf
            <input type="email" name="email" value="{{ old('email') }}" placeholder="Email"
                   required class="w-full border rounded px-3 py-2">
            <input type="password" name="password" placeholder="Password"
                   required class="w-full border rounded px-3 py-2">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember"> Remember me
            </label>
            <button class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700">
                Login
            </button>
        </form><a class="text-blue-600" href="{{ route('frontend.password.request') }}">Forgot password?</a>

        <p class="text-sm text-gray-500 mt-4 text-center">
            Don't have an account?
            <a href="{{ route('frontend.register') }}" class="text-blue-600 hover:underline">Register</a>
        </p>
    </div>
@endsection