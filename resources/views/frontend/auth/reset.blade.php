@extends('frontend.layouts.app')
@section('title', 'Reset password')
@section('content')
<div class="max-w-lg mx-auto my-12 bg-white border rounded-xl p-6 shadow-sm">
<h1 class="text-2xl font-bold mb-2">Choose a new password</h1><p class="text-sm text-gray-600 mb-5">Use at least eight characters.</p>
<form method="POST" class="space-y-4" action="{{ route('frontend.password.update) }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<label class="block">Email<input class="border rounded p-3 w-full" type="email" name="email" required autocomplete="email" value="{{ old('email',$email) }}"></label>
<label class="block">New password<input class="border rounded p-3 w-full" type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
<label class="block">Confirm password<input class="border rounded p-3 w-full" type="password" name="password_confirmation" required minlength="8" maxlength="72" autocomplete="new-password"></label>
<button type="submit" class="bg-green-800 text-white rounded-lg w-full py-3 font-semibold">Reset password</button></form><a href="{{ route('frontend.login') }}" class="inline-block text-green-800 mt-4">Back to sign in</a></div>
@endsection
