<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class LockScreenController extends Controller
{
    public function lock(Request $request)
    {
        $request->session()->put('admin.locked', true);
        $request->session()->regenerate(true);
        return redirect()->route('admin.lock-screen.show');
    }

    public function show(Request $request)
    {
        if (!$request->session()->has('admin.locked')) {
            return redirect()->route('admin.dashboard');
        }
        return response()->view('admin.auth.lock-screen', ['admin' => Auth::guard('admin')->user()])->header('Cache-Control', 'private, no-store');
    }

    public function unlock(Request $request)
    {
        if (!$request->session()->has('admin.locked')) {
            return redirect()->route('admin.dashboard');
        }
        $data = $request->validate(['password' => 'required|string|max:255']);
        $admin = Auth::guard('admin')->user();
        $key = 'admin-unlock:' . $admin->getAuthIdentifier();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return redirect()->route('admin.lock-screen.show')->withErrors(['password' => 'Too many attempts. Try again in a minute.']);
        }
        RateLimiter::hit($key, 60);
        if (!Hash::check($data['password'], $admin->getAuthPassword())) {
            return redirect()->route('admin.lock-screen.show')->withErrors(['password' => 'Incorrect password.']);
        }
        RateLimiter::clear($key);
        $request->session()->forget('admin.locked');
        $request->session()->regenerate(true);
        return redirect()->route('admin.dashboard');
    }
}
