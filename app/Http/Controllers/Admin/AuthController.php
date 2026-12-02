<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use App\Traits\LogsAdminActivity;

class AuthController extends Controller
{
    use LogsAdminActivity;
    /**
     * Show the login form
     */
    public function showLogin()
    {
        return view('admin.auth.login');
    }

    /**
     * Handle login request
     */
    public function login(Request $request)
    {
        // Validate the request
        $request->validate([
            'email' => 'required|email|max:255',
            'password' => 'required|string|max:255',
        ]);

        // Get credentials and remember me value
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');
        $key = 'admin-login:'.hash('sha256', strtolower($credentials['email']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email' => 'Too many attempts. Try again later.'])->onlyInput('email');
        }
        RateLimiter::hit($key, 60);

        // Attempt login
        if (Auth::guard('admin')->attempt($credentials + ['is_active' => true], $remember)) {

            RateLimiter::clear($key);
            $request->session()->regenerate();
            // Log login activity
            $this->logLogin('Admin logged into dashboard');


            return redirect()->intended(route('admin.dashboard'));
        }

        // Login failed
        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Handle logout request
     */
    public function logout(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        if ($admin) {
            $this->logLogout('Admin logged out');
        }

        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
