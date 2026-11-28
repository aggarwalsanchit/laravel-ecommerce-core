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

        $middleware->redirectGuestsTo(
            fn() => route('frontend.login')
        );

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
        //
    })
    ->create();
