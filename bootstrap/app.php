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
        $middleware->redirectGuestsTo(fn () => \App\Services\StorefrontPages::active() ? route('frontend.storefront.login') : route('frontend.login'));
        $middleware->redirectUsersTo(fn () => \App\Services\StorefrontPages::active() ? route('frontend.storefront.account') : route('frontend.account'));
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
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) {
            if (!$request->expectsJson() && \App\Services\StorefrontPages::active() && view()->exists('storefront.pages.error404')) {
                $layouts=app(\App\Services\StorefrontLayouts::class);
                if ($layouts->available($layouts->catalog())) return response()->view('storefront.pages.error404',[],404);
            }
        });
        // Apply the same private-response headers to rendered error responses.
        $exceptions->respond(fn (\Symfony\Component\HttpFoundation\Response $response) => \App\Http\Middleware\SecurityHeaders::apply(request(), $response));
        $exceptions->dontFlash(["gateway_secret", "password", "password_confirmation", "current_password", "access_code", "razorpay_signature", "key_secret", "webhook_secret", "api_secret", "token", "otp", "code", "email_code", "recovery_code", "guest_order_secret", "bank_account_number", "account_number", "razorpay_payment_id", "razorpay_order_id"]);
    })
    ->create();
