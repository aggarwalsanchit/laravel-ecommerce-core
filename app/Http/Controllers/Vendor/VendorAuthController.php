<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\Vendor;
use App\Models\Vendor\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Traits\LogsVendorActivity;

class VendorAuthController extends Controller
{
    use LogsVendorActivity;

    public function showLoginForm()
    {
        return view('marketplace.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email|max:255',
            'password' => 'required|string|max:255',
        ]);

        $throttleKey = 'vendor-login:' . Str::lower(
            $credentials['email']
        ) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {

            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Too many login attempts. Try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        if (!Auth::guard('vendor')->attempt(
            $credentials + ['is_active' => true],
            $request->boolean('remember')
        )) {

            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        $vendor = Auth::guard('vendor')->user();

        $shop = $vendor->shop;

        if (
            !$vendor->is_active ||
            !$shop ||
            $shop->account_status === 'suspended'
        ) {

            RateLimiter::hit($throttleKey, 60);
            Auth::guard('vendor')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Your account or shop is inactive. Please contact support.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        $vendor->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $this->logLogin(
            'Vendor logged into dashboard'
        );

        return redirect()->intended(route('vendor.dashboard'));
    }

    public function showRegisterForm()
    {
        return view('marketplace.auth.register');
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            // Personal Information
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:vendors,email',
            'password' => 'required|string|min:8|max:72|confirmed',

            // Shop Information
            'shop_name' => 'required|string|max:255',
            'shop_slug' => 'nullable|string|unique:shops,shop_slug',

            'terms' => 'required|accepted',
        ], [
            'name.required' => 'Please enter your full name',
            'email.required' => 'Please enter your email address',
            'email.unique' => 'This email is already registered',
            'password.required' => 'Please create a password',
            'password.min' => 'Password must be at least 8 characters',
            'password.confirmed' => 'Password confirmation does not match',
            'shop_name.required' => 'Please enter your shop name',
            'terms.required' => 'You must agree to the terms and conditions',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except(['password', 'password_confirmation', 'current_password']));
        }

        $validated = $validator->validated();
        
        DB::beginTransaction();

        try {


            // Generate unique slug
            $slug = $validated['shop_slug'] ?? Str::slug($validated['shop_name']);
            $originalSlug = $slug;
            $count = 1;
            while (Shop::where('shop_slug', $slug)->exists()) {
                $slug = $originalSlug . '-' . $count++;
            }
            
            // Create Shop
            $shop = Shop::create([
                'shop_name' => $validated['shop_name'],
                'shop_slug' => $slug,
                'account_status' => 'pending',
                'vendor_type' => 'third_party',
                'profile_completed' => '10',
            ]);

            // Create Vendor
            $vendor = Vendor::create([
                'shop_id' => $shop->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                // 'account_status' => 'pending',
                // 'verification_status' => 'pending',
                'vendor_role' => 'vendor',
                'is_owner' => 1
            ]);

            $vendor->syncRoles(['vendor']);

            DB::commit();

            // Login the vendor
            Auth::guard('vendor')->login($vendor);

            $request->session()->regenerate();

            $sent = \App\Services\TransactionalMail::welcome($vendor, 'vendor');
            return redirect()->route('vendor.dashboard')->with('success', $sent ? 'Registration successful. Check your email to verify your address.' : 'Registration successful. Use the verification button in your dashboard to resend.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Vendor registration failed', ['exception_type' => get_class($e)]);

            return back()->with('error', 'Something went wrong! Please try again.')->withInput($request->except(['password', 'password_confirmation', 'current_password']));
        }
    }

    public function logout(Request $request)
    {
        if (Auth::guard('vendor')->check()) {

            $this->logLogout('Vendor logged out');

            Auth::guard('vendor')->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('vendor.login');
    }
}
