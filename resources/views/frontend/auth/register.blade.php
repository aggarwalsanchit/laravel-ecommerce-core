@extends('frontend.layouts.app')

@section('title', 'Register')

@section('content')
    <div class="max-w-md mx-auto bg-white rounded-lg border p-6">
        <h1 class="text-xl font-bold mb-4">Create Account</h1>

        @if($errors->any())
            <div class="bg-red-100 text-red-800 px-3 py-2 rounded mb-4 text-sm">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('frontend.register.submit') }}" class="space-y-4">
            @csrf
            <input type="text" name="name" value="{{ old('name') }}" placeholder="Full Name"
                   required class="w-full border rounded px-3 py-2">
            <input type="email" name="email" value="{{ old('email') }}" placeholder="Email"
                   required class="w-full border rounded px-3 py-2">
            <input type="password" name="password" placeholder="Password"
                   required class="w-full border rounded px-3 py-2">
            <input type="password" name="password_confirmation" placeholder="Confirm Password"
                   required class="w-full border rounded px-3 py-2">
            <button class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700">
                Register
            </button>
        </form>

        <p class="text-sm text-gray-500 mt-4 text-center">
            Already have an account?
            <a href="{{ route('frontend.login') }}" class="text-blue-600 hover:underline">Login</a>
        </p>
    </div>
@endsection