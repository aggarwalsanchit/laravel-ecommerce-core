<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(
    basePath: dirname(__DIR__)
)
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->web(prepend: [\App\Http\Middleware\SelectPanelSession::class]);
        $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class, \App\Http\Middleware\RequestAudit::class]);
        $middleware->validateCsrfTokens(except: ['webhooks/razorpay']);
        $middleware->redirectGuestsTo(fn () => route('frontend.login'));
        $middleware->redirectUsersTo(fn () => route('frontend.account'));
        $middleware->alias([

            'role' =>
                \Spatie\Permission\Middleware\RoleMiddleware::class,

            'permission' =>
                \Spatie\Permission\Middleware\PermissionMiddleware::class,

            'role_or_permission' =>
                \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,

            'admin.guest' =>
                \App\Http\Middleware\RedirectIfAdminAuthenticated::class,

            'vendor.guest' =>
                \App\Http\Middleware\RedirectIfVendorAuthenticated::class,

            'admin.auth' =>
                \App\Http\Middleware\AdminMiddleware::class,

            'vendor.auth' =>
                \App\Http\Middleware\VendorMiddleware::class,

            'vendor.permission' =>
                \App\Http\Middleware\VendorPermission::class,

            'vendor.verified' =>
                \App\Http\Middleware\EnsureShopIsVerified::class,

            'vendor.protect-permissions' =>
                \App\Http\Middleware\ProtectGlobalVendorPermissions::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(["gateway_secret", "password", "password_confirmation", "current_password", "access_code", "razorpay_signature", "key_secret", "webhook_secret", "api_secret", "token"]);
    })
    ->create();
