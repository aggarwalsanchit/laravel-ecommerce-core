<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $admin = Auth::guard('admin')->user();

        if (!$admin) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return redirect()->guest(
                route('admin.login')
            );
        }

        if (!$admin->is_active) {
            Auth::guard('admin')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your account is inactive.',
                ], 403);
            }

            return redirect()
                ->route('admin.login')
                ->withErrors([
                    'email' => 'Your account is inactive.',
                ]);
        }

        if ($request->session()->has('admin.locked') && !$request->routeIs('admin.lock-screen.show', 'admin.lock-screen.unlock', 'admin.lock-screen.lock', 'admin.logout')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Admin session locked.'], 423);
            }
            return redirect()->route('admin.lock-screen.show');
        }

        return $next($request);
    }
}
