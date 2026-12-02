<?php

// app/Http/Controllers/Vendor/ForgotPasswordController.php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;

class VendorForgotPasswordController extends Controller
{
    // Show forgot password form
    public function showForgotForm()
    {
        return view('marketplace.auth.forgot-password');
    }

    // Send reset link email
    public function sendResetLink(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255']);
        try { Password::broker('vendors')->sendResetLink($data + ['is_active'=>true]); } catch (\Throwable $e) { report($e); }
        return back()->with('status', 'If the account exists, a reset link will be sent.');
    }
}
