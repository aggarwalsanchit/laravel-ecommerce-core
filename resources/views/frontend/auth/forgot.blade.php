@extends('frontend.layouts.app')
@section('title', 'Forgot password')
@section('content')
<div class="max-w-lg mx-auto my-12 bg-white border rounded-xl p-6 shadow-sm">
<h1 class="text-2xl font-bold mb-2">Forgot your password?</h1><p class="text-sm text-gray-600 mb-5">Enter your account email. If eligible, a private password reset link will be sent.</p>
<form method="POST" class="space-y-4" action="{{ route('frontend.password.email) }}">@csrf
<label class="block">Email<input class="border rounded p-3 w-full" type="email" name="email" required maxlength="255" autocomplete="email" value="{{ old('email') }}"></label>
<button type="submit" class="bg-green-800 text-white rounded-lg w-full py-3 font-semibold">Send reset link</button></form><a href="{{ route('frontend.login') }}" class="inline-block text-green-800 mt-4">Back to sign in</a></div>
@endsection
