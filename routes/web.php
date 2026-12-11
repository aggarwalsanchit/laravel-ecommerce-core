<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\State;
use App\Models\City;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\AdminVendorController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\AdminActivityLogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\SizeController;
use App\Http\Controllers\Admin\ColorController;
use App\Http\Controllers\Admin\AttributeGroupController;
use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\AttributeValueController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\VerificationDocumentController;

use App\Http\Controllers\Vendor\VendorApprovedController;
use App\Http\Controllers\Vendor\VendorAuthController;
use App\Http\Controllers\Vendor\VendorForgotPasswordController;
use App\Http\Controllers\Vendor\VendorResetPasswordController;
use App\Http\Controllers\Vendor\VendorDashboardController;
use App\Http\Controllers\Vendor\VendorProductController;
use App\Http\Controllers\Vendor\VendorProfileController;
use App\Http\Controllers\Vendor\VendorCategoryController;
use App\Http\Controllers\Vendor\VendorBrandController;
use App\Http\Controllers\Vendor\VendorUserController;
use App\Http\Controllers\Vendor\VendorRoleController;
use App\Http\Controllers\Vendor\VendorPermissionController;
use App\Http\Controllers\Vendor\VendorActivityLogController;
use App\Http\Controllers\Vendor\VendorColorController;
use App\Http\Controllers\Vendor\VendorSizeController;
use App\Http\Controllers\Vendor\VendorAttributeController;

use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\ProductController as FrontProductController;
use App\Http\Controllers\Frontend\CartController;
use App\Http\Controllers\Frontend\CheckoutController;
use App\Http\Controllers\Frontend\AuthController as FrontAuthController;
use App\Http\Controllers\Frontend\OrderController;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('admin.guest')->group(function () {
        // ==================== LOGINS ====================
        Route::get('/', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1,admin-login-submit')->name('login.submit');
    });

    Route::middleware(['admin.auth'])->group(function () {
        Route::post('/lock-screen', [\App\Http\Controllers\Admin\LockScreenController::class, 'lock'])->name('lock-screen.lock');
        Route::get('/lock-screen', [\App\Http\Controllers\Admin\LockScreenController::class, 'show'])->name('lock-screen.show');
        Route::post('/lock-screen/unlock', [\App\Http\Controllers\Admin\LockScreenController::class, 'unlock'])->middleware('throttle:10,1,admin-unlock')->name('lock-screen.unlock');

        Route::get('/product-inline/lookup',[\App\Http\Controllers\ProductInlineCatalogController::class,'lookup'])->middleware('throttle:60,1')->name('product-inline.lookup');
        Route::get('/database-backups', [\App\Http\Controllers\Admin\DatabaseBackupController::class,'index'])->name('database-backups.index');
        Route::post('/database-backups', [\App\Http\Controllers\Admin\DatabaseBackupController::class,'store'])->middleware('throttle:2,5,admin-database-backup')->name('database-backups.store');
        Route::get('/cms-faq/{kind}', [\App\Http\Controllers\Admin\CmsSupportController::class,'index'])->name('cms-faq.index');
        Route::post('/cms-faq/{kind}', [\App\Http\Controllers\Admin\CmsSupportController::class,'save'])->name('cms-faq.store');
        Route::put('/cms-faq/{kind}/{id}', [\App\Http\Controllers\Admin\CmsSupportController::class,'save'])->whereNumber('id')->name('cms-faq.update');
        Route::delete('/cms-faq/{kind}/{id}', [\App\Http\Controllers\Admin\CmsSupportController::class,'destroy'])->whereNumber('id')->name('cms-faq.destroy');
        Route::get('/cms-enquiries', [\App\Http\Controllers\Admin\CmsSupportController::class,'enquiries'])->name('cms-enquiries.index');
        Route::patch('/cms-enquiries/{id}', [\App\Http\Controllers\Admin\CmsSupportController::class,'status'])->whereNumber('id')->name('cms-enquiries.status');
        if (config('storefront.enabled')) {
            Route::get('/storefront-builder/product-details', [\App\Http\Controllers\StorefrontProductDesignController::class,'index'])->name('storefront-products.index');
            Route::get('/storefront-builder/product-details/{id}', [\App\Http\Controllers\StorefrontProductDesignController::class,'edit'])->whereNumber('id')->name('storefront-products.edit');
            Route::post('/storefront-builder/product-details/{id}', [\App\Http\Controllers\StorefrontProductDesignController::class,'save'])->whereNumber('id')->middleware('throttle:20,1')->name('storefront-products.save');
            Route::get('/storefront-builder/product-reference/{design}', [\App\Http\Controllers\StorefrontProductDesignController::class,'reference'])->name('storefront-products.reference');
            Route::get('/storefront-builder/product-tags', [\App\Http\Controllers\StorefrontProductTagController::class,'index'])->name('storefront-tags.index');
            Route::post('/storefront-builder/product-tags', [\App\Http\Controllers\StorefrontProductTagController::class,'store'])->middleware('throttle:20,1')->name('storefront-tags.store');
            Route::put('/storefront-builder/product-tags/{id}', [\App\Http\Controllers\StorefrontProductTagController::class,'update'])->whereNumber('id')->middleware('throttle:30,1')->name('storefront-tags.update');
            Route::post('/storefront-builder/product-details/{id}/tags', [\App\Http\Controllers\StorefrontProductTagController::class,'storeForProduct'])->whereNumber('id')->middleware('throttle:20,1')->name('storefront-tags.product');
            Route::get('/storefront-builder/page-content/{page}', [\App\Http\Controllers\Admin\StorefrontPageCopyController::class,'index'])->where('page','about|faq|contact')->name('storefront-copy.index');
            Route::put('/storefront-builder/page-content/{page}', [\App\Http\Controllers\Admin\StorefrontPageCopyController::class,'save'])->where('page','about|faq|contact')->middleware('throttle:15,1')->name('storefront-copy.save');
            Route::post('/storefront-builder/page-content/{page}/reset', [\App\Http\Controllers\Admin\StorefrontPageCopyController::class,'reset'])->where('page','about|faq|contact')->middleware('throttle:5,1')->name('storefront-copy.reset');
            Route::get('/storefront-builder/pages/{group}', [\App\Http\Controllers\Admin\StorefrontPagesController::class,'index'])->where('group','catalog|checkout|account|auth|support')->name('storefront-pages.index');
            Route::get('/storefront-layout', [\App\Http\Controllers\Admin\StorefrontLayoutController::class,'index'])->name('storefront-layout.index');
            Route::post('/storefront-layout', [\App\Http\Controllers\Admin\StorefrontLayoutController::class,'save'])->middleware('throttle:15,1,storefront-layout-save')->name('storefront-layout.save');
            Route::post('/storefront-layout/preview', [\App\Http\Controllers\Admin\StorefrontLayoutController::class,'preview'])->middleware('throttle:30,1,storefront-layout-preview')->name('storefront-layout.preview');
            Route::get('/storefront-layout/reference/{design}', [\App\Http\Controllers\Admin\StorefrontLayoutController::class,'reference'])->where('design','[a-z0-9-]+')->middleware('throttle:60,1,storefront-layout-reference')->name('storefront-layout.reference');
        }
        Route::get('/homepage-sections', [\App\Http\Controllers\Admin\HomepageSectionController::class,'index'])->name('homepage-sections.index');
        Route::post('/homepage-sections/{key}', [\App\Http\Controllers\Admin\HomepageSectionController::class,'save'])->middleware('throttle:30,1,homepage-section-save')->name('homepage-sections.save');
        Route::get('/homepage-features/{kind}', [\App\Http\Controllers\Admin\HomepageFeatureController::class,'index'])->name('homepage-features.index');
        Route::post('/homepage-features/{kind}', [\App\Http\Controllers\Admin\HomepageFeatureController::class,'save'])->middleware('throttle:30,1,homepage-feature-save')->name('homepage-features.save');
        Route::delete('/homepage-features/{kind}/{id}', [\App\Http\Controllers\Admin\HomepageFeatureController::class,'destroy'])->whereNumber('id')->middleware('throttle:30,1,homepage-feature-delete')->name('homepage-features.destroy');
        Route::get('/homepage-banners', [\App\Http\Controllers\Admin\HomepageBannerController::class,'index'])->name('homepage-banners.index');
        Route::get('/homepage-banners/create', [\App\Http\Controllers\Admin\HomepageBannerController::class,'create'])->name('homepage-banners.create');
        Route::post('/homepage-banners', [\App\Http\Controllers\Admin\HomepageBannerController::class,'save'])->middleware('throttle:15,1,admin-banner-store')->name('homepage-banners.store');
        Route::get('/homepage-banners/{id}/edit', [\App\Http\Controllers\Admin\HomepageBannerController::class,'edit'])->whereNumber('id')->name('homepage-banners.edit');
        Route::put('/homepage-banners/{id}', [\App\Http\Controllers\Admin\HomepageBannerController::class,'save'])->whereNumber('id')->middleware('throttle:15,1,admin-banner-update')->name('homepage-banners.update');
        Route::delete('/homepage-banners/{id}', [\App\Http\Controllers\Admin\HomepageBannerController::class,'destroy'])->whereNumber('id')->middleware('throttle:15,1,admin-banner-destroy')->name('homepage-banners.destroy');
        Route::get('/cms-pages', [\App\Http\Controllers\Admin\CmsPageController::class,'index'])->name('cms-pages.index');
        Route::get('/cms-pages/create', [\App\Http\Controllers\Admin\CmsPageController::class,'create'])->name('cms-pages.create');
        Route::post('/cms-pages', [\App\Http\Controllers\Admin\CmsPageController::class,'store'])->middleware('throttle:20,1,admin-cms-store')->name('cms-pages.store');
        Route::get('/cms-pages/{id}/edit', [\App\Http\Controllers\Admin\CmsPageController::class,'edit'])->whereNumber('id')->name('cms-pages.edit');
        Route::put('/cms-pages/{id}', [\App\Http\Controllers\Admin\CmsPageController::class,'update'])->whereNumber('id')->middleware('throttle:20,1,admin-cms-update')->name('cms-pages.update');
        Route::delete('/cms-pages/{id}', [\App\Http\Controllers\Admin\CmsPageController::class,'destroy'])->whereNumber('id')->middleware('throttle:10,1,admin-cms-delete')->name('cms-pages.destroy');
        Route::get('/website-settings', [\App\Http\Controllers\Admin\WebsiteSettingsController::class,'index'])->name('website-settings.index');
        Route::post('/website-settings', [\App\Http\Controllers\Admin\WebsiteSettingsController::class,'update'])->middleware('throttle:5,1,admin-website-settings-update')->name('website-settings.update');
        Route::get('/notifications/feed', [\App\Http\Controllers\NotificationCenterController::class,'feed'])->middleware('throttle:60,1,admin-notifications-feed')->name('notifications.feed');
        Route::post('/notifications/socket-auth', [\App\Http\Controllers\NotificationCenterController::class,'socketAuth'])->middleware('throttle:30,1,admin-notifications-socket-auth')->name('notifications.socket-auth');
        Route::get('/notification-preferences', [\App\Http\Controllers\NotificationPreferencesController::class,'index'])->middleware('throttle:30,1,admin-notifications-preferences')->name('notifications.preferences');
        Route::get('/notification-deliveries', [\App\Http\Controllers\NotificationDeliveryController::class,'index'])->name('notifications.deliveries');
        Route::post('/notification-deliveries/{id}/retry', [\App\Http\Controllers\NotificationDeliveryController::class,'retry'])->whereUuid('id')->middleware('throttle:5,1,admin-notifications-deliveries-retry')->name('notifications.deliveries.retry');
        Route::post('/notification-deliveries/{id}/resolve', [\App\Http\Controllers\NotificationDeliveryController::class,'resolve'])->whereUuid('id')->middleware('throttle:5,1,admin-notifications-deliveries-resolve')->name('notifications.deliveries.resolve');
        
        Route::post('/email-verification', [\App\Http\Controllers\PanelEmailVerificationController::class,'send'])->middleware('throttle:3,1')->name('email.send');
        Route::get('/email-verification/{id}/{hash}', [\App\Http\Controllers\PanelEmailVerificationController::class,'verify'])->middleware(['signed','throttle:10,1'])->whereNumber('id')->name('email.verify');
        Route::get('/notification-templates', [\App\Http\Controllers\NotificationTemplateController::class,'index'])->name('notifications.templates');
        Route::post('/notification-templates/preview', [\App\Http\Controllers\NotificationTemplateController::class,'preview'])->middleware('throttle:5,1,admin-notifications-templates-preview')->name('notifications.templates.preview');
        Route::post('/notification-templates', [\App\Http\Controllers\NotificationTemplateController::class,'update'])->middleware('throttle:10,1,admin-notifications-templates-update')->name('notifications.templates.update');
        Route::get('/notification-preferences/global', [\App\Http\Controllers\NotificationPreferencesController::class,'index'])->middleware('throttle:10,1,admin-notifications-global')->name('notifications.global');
        Route::post('/notification-preferences', [\App\Http\Controllers\NotificationPreferencesController::class,'update'])->middleware('throttle:30,1,admin-notifications-preferences-update')->name('notifications.preferences.update');
        Route::post('/notification-preferences/global', [\App\Http\Controllers\NotificationPreferencesController::class,'update'])->middleware('throttle:10,1,admin-notifications-global-update')->name('notifications.global.update');
        Route::get('/notifications', [\App\Http\Controllers\NotificationCenterController::class,'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationCenterController::class,'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationCenterController::class,'read'])->whereUuid('id')->name('notifications.read');
        Route::get('/engagement', [\App\Http\Controllers\EngagementController::class,'analytics'])->name('engagement');
        Route::get('/inventory', [\App\Http\Controllers\InventoryController::class,'index'])->middleware('permission:view_all_products,admin')->name('inventory.index');
        Route::post('/inventory/adjust', [\App\Http\Controllers\InventoryController::class,'adjust'])->middleware('permission:view_all_products,admin')->name('inventory.adjust');
        Route::get('/billing/commission.pdf',[\App\Http\Controllers\ShopBillingController::class,'adminCommissionPdf'])->middleware('throttle:10,1')->name('billing.commission.pdf');
        Route::get('/billing/commission.csv', [\App\Http\Controllers\ShopBillingController::class,'adminCommission'])->name('billing.commission');
        Route::get('/billing/receipt/{id}', [\App\Http\Controllers\ShopBillingController::class,'adminReceipt'])->whereNumber('id')->name('billing.receipt');
        Route::get('/billing/plans', [\App\Http\Controllers\ShopBillingController::class,'adminIndex'])->name('billing.index');
        Route::post('/billing/plans', [\App\Http\Controllers\ShopBillingController::class,'savePlan'])->name('billing.store');
        Route::post('/billing/plans/{id}/disable', [\App\Http\Controllers\ShopBillingController::class,'disablePlan'])->whereNumber('id')->name('billing.disable');
        Route::get('payments/{payment}/refunds', [\App\Http\Controllers\Admin\RefundController::class,'show'])->middleware('permission:view_payments,admin')->name('refunds.show');
        Route::post('payments/{payment}/refunds', [\App\Http\Controllers\Admin\RefundController::class,'store'])->middleware(['permission:view_payments,admin','throttle:5,1,admin-refunds-store'])->name('refunds.store');
        Route::post('payments/{payment}/refunds/sync', [\App\Http\Controllers\Admin\RefundController::class,'sync'])->middleware(['permission:view_payments,admin','throttle:10,1,admin-refunds-sync'])->name('refunds.sync');
        Route::get('payment-settings', [\App\Http\Controllers\Admin\PaymentSettingsController::class,'index'])->name('payment-settings.index');
        Route::post('payment-settings', [\App\Http\Controllers\Admin\PaymentSettingsController::class,'update'])->middleware('throttle:5,1,admin-payment-settings-update')->name('payment-settings.update');
        Route::post('payment-settings/test', [\App\Http\Controllers\Admin\PaymentSettingsController::class,'test'])->middleware('throttle:5,1,admin-payment-settings-test')->name('payment-settings.test');
        Route::get('finance/tax-readiness',[\App\Http\Controllers\Admin\TaxReadinessController::class,'index'])->name('finance.tax-readiness');
        Route::post('finance/tax-readiness/{id}',[\App\Http\Controllers\Admin\TaxReadinessController::class,'save'])->whereNumber('id')->middleware('throttle:10,1')->name('finance.tax-save');
        Route::post('finance/tax-calculate',[\App\Http\Controllers\Admin\TaxReadinessController::class,'calculate'])->middleware('throttle:20,1')->name('finance.tax-calculate');
        Route::get('finance/checkout-attempts', [\App\Http\Controllers\SettlementController::class,'attempts'])->name('finance.attempts');
        Route::get('finance/statement.pdf',[\App\Http\Controllers\SettlementController::class,'adminPdf'])->middleware('throttle:10,1')->name('finance.pdf');
        Route::get('finance/statement', [\App\Http\Controllers\SettlementController::class,'adminStatement'])->name('finance.statement');
        Route::get('finance', [\App\Http\Controllers\SettlementController::class,'adminIndex'])->name('finance.index');
        Route::post('finance/{order}/route-test', [\App\Http\Controllers\SettlementController::class,'routeTest'])->middleware('throttle:5,1,route-test-transfer')->name('finance.route-test');
        Route::post('finance/{order}/simulate', [\App\Http\Controllers\SettlementController::class,'simulate'])->middleware('throttle:10,1,settlement-simulate')->name('finance.simulate');
        Route::get('payments', [\App\Http\Controllers\Admin\PaymentController::class,'index'])->middleware('permission:view_payments,admin')->name('payments.index');
        Route::post('orders/{order}/collect-cod', [\App\Http\Controllers\Admin\PaymentController::class,'collect'])->middleware('permission:view_payments,admin')->name('payments.collect');
        Route::get('orders', [\App\Http\Controllers\Admin\OrderController::class,'index'])->middleware('permission:view_all_orders,admin')->name('orders.index');
        Route::get('product-questions', [\App\Http\Controllers\ProductQuestionController::class,'index'])->name('product-questions.index');
        Route::post('product-questions/{id}', [\App\Http\Controllers\ProductQuestionController::class,'update'])->whereNumber('id')->middleware('throttle:20,1,admin-product-question-update')->name('product-questions.update');
        Route::get('exchanges', [\App\Http\Controllers\ExchangeManagementController::class,'index'])->name('exchanges.index');
        Route::get('exchanges/products', [\App\Http\Controllers\ExchangeManagementController::class,'products'])->name('exchanges.products');
        Route::post('exchanges/products/{id}', [\App\Http\Controllers\ExchangeManagementController::class,'productSave'])->whereNumber('id')->middleware('throttle:20,1,admin-exchange-product')->name('exchanges.products.save');
        Route::get('exchanges/{id}', [\App\Http\Controllers\ExchangeManagementController::class,'show'])->whereNumber('id')->name('exchanges.show');
        Route::post('exchanges/{id}', [\App\Http\Controllers\ExchangeManagementController::class,'update'])->whereNumber('id')->middleware('throttle:10,1,admin-exchange-update')->name('exchanges.update');
        Route::get('shipping-settings', [\App\Http\Controllers\BasicShippingController::class,'index'])->name('shipping.index');
        Route::post('shipping-settings/{shop}', [\App\Http\Controllers\BasicShippingController::class,'adminSave'])->middleware('throttle:10,1,admin-shipping')->name('shipping.save');
        Route::post('orders/{order}/tracking', [\App\Http\Controllers\BasicShippingController::class,'adminTracking'])->middleware(['permission:view_all_orders,admin','permission:update_all_orders,admin'])->name('orders.tracking');
        Route::get('orders/{order}/receipt',[\App\Http\Controllers\OrderReceiptController::class,'download'])->middleware(['permission:view_all_orders,admin','throttle:15,1'])->name('orders.receipt');
        Route::get('orders/{order}', [\App\Http\Controllers\Admin\OrderController::class,'show'])->middleware('permission:view_all_orders,admin')->name('orders.show');
        Route::post('orders/{order}/cancel', [\App\Http\Controllers\Admin\OrderController::class,'cancel'])->middleware(['permission:view_all_orders,admin','permission:update_all_orders,admin','throttle:10,1,admin-order-cancel'])->name('orders.cancel');
        Route::post('orders/{order}/update-status', [\App\Http\Controllers\Admin\OrderController::class,'status'])->middleware(['permission:view_all_orders,admin','permission:update_all_orders,admin'])->name('orders.update-status');
        Route::get('customers', [\App\Http\Controllers\Admin\CustomerController::class,'index'])->name('customers.index');
        Route::get('customers/guests',[\App\Http\Controllers\GuestCustomerDirectoryController::class,'index'])->name('customers.guests');
        Route::get('customers/{user}', [\App\Http\Controllers\Admin\CustomerController::class,'show'])->whereNumber('user')->name('customers.show');
        Route::patch('customers/{user}/status', [\App\Http\Controllers\Admin\CustomerController::class,'status'])->name('customers.status');
        Route::get('customer-reviews', [\App\Http\Controllers\Admin\CustomerController::class,'reviews'])->name('customers.reviews');
        Route::patch('customer-reviews/{rating}', [\App\Http\Controllers\Admin\CustomerController::class,'moderate'])->name('customers.moderate');
        // ==================== DASHBOARD ================
        Route::get('/dashboard', [DashboardController::class, 'showDashboard'])->name('dashboard');

        // ==================== USERS ====================
        Route::resource('users', UserController::class);
        Route::post('/users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
        Route::post('/users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
        Route::post('/users/bulk-action', [UserController::class, 'bulkAction'])->name('users.bulk-action');

        // ==================== ROLES ====================
        Route::resource('roles', RoleController::class);
        Route::get('/roles/{role}/assign-permissions', [RoleController::class, 'assignPermissions'])->name('roles.assign-permissions');
        Route::post('/roles/{role}/sync-permissions', [RoleController::class, 'syncPermissions'])->name('roles.sync-permissions');
        Route::post('/roles/bulk-action', [RoleController::class, 'bulkAction'])->name('roles.bulk-action');

        // ==================== PERMISSIONS ==============
        Route::resource('permissions', PermissionController::class);
        Route::post('/permissions/bulk-action', [PermissionController::class, 'bulkAction'])->name('permissions.bulk-action');

        // ==================== PROFILE ==================
        Route::prefix('profile')->name('profile.')->group(function () {
            Route::get('/', [ProfileController::class, 'index'])->name('index');
            Route::get('/edit', [ProfileController::class, 'edit'])->name('edit');
            Route::put('/update', [ProfileController::class, 'update'])->name('update');
            Route::get('/change-password', [ProfileController::class, 'changePassword'])->name('change-password');
            Route::post('/update-password', [ProfileController::class, 'updatePassword'])->name('update-password');
        });

        // ==================== LOCATIONS ================
        Route::get('location/states/{countryId}', [ProfileController::class, 'getStates'])->name('location.states');
        Route::get('location/cities/{stateId}', function () {
            return response()->json([]);
        })->name('location.cities');
        Route::get('admin/location/phone-code/{countryId}', [ProfileController::class, 'getPhoneCode'])->name('admin.location.phone-code');
        Route::get('location/phone-code/{countryId}', [ProfileController::class, 'getPhoneCode'])->name('location.phone-code');

        // ==================== LOGS ====================
        Route::get('/request-audit', [\App\Http\Controllers\RequestAuditController::class, 'index'])->name('request-audit');
        Route::prefix('activity-logs')->name('activity-logs.')->group(function () {
            Route::get('/', [AdminActivityLogController::class, 'index'])->name('index');
            Route::get('/{id}', [AdminActivityLogController::class, 'show'])->name('show');
            Route::get('/export/csv', [AdminActivityLogController::class, 'export'])->name('export');
        });

        Route::get('/verification-documents/{id}/download', [
            VerificationDocumentController::class,
            'adminDownload'
        ])->whereNumber('id')
            ->middleware('permission:approve_vendors,admin')
            ->name('verification-documents.download');

        Route::post('/vendors/{id}/product-approval-policy', [AdminVendorController::class, 'productApprovalPolicy'])->whereNumber('id')->middleware(['permission:view_vendors,admin','permission:approve_vendors,admin'])->name('vendors.product-approval-policy');
        Route::post('/vendors/{id}/profile-changes/{change}/review', [AdminVendorController::class, 'reviewProfileChange'])->whereNumber('id')->whereNumber('change')->middleware(['permission:view_vendors,admin','permission:approve_vendors,admin'])->name('vendors.profile-changes.review');

        Route::post('/vendors/{id}/documents/{document}/review', [AdminVendorController::class, 'reviewDocument'])->whereNumber('id')->whereNumber('document')->middleware(['permission:view_vendors,admin','permission:approve_vendors,admin'])->name('vendors.documents.review');

        Route::post('/vendors/{id}/documents/accept-all', [AdminVendorController::class, 'acceptAllDocuments'])->whereNumber('id')->middleware(['permission:view_vendors,admin','permission:approve_vendors,admin'])->name('vendors.documents.accept-all');

        // ==================== VENDORS =================

        Route::prefix('vendors')
            ->name('vendors.')
            ->middleware('permission:view_vendors,admin')
            ->group(function () {

                Route::get('/', [
                    AdminVendorController::class,
                    'index'
                ])->name('index');

                Route::get('/{id}', [
                    AdminVendorController::class,
                    'show'
                ])->whereNumber('id')->name('show');

                Route::get('/{id}/staff', [
                    AdminVendorController::class,
                    'staff'
                ])->whereNumber('id')->name('staff');

                Route::post('/{id}/change-type', [
                    AdminVendorController::class,
                    'changeType'
                ])->middleware('role:super_admin,admin')
                    ->whereNumber('id')
                    ->name('change-type');

                Route::post('/{id}/approve', [
                    AdminVendorController::class,
                    'approve'
                ])->middleware('permission:approve_vendors,admin')
                    ->whereNumber('id')
                    ->name('approve');

                Route::post('/{id}/reject', [
                    AdminVendorController::class,
                    'reject'
                ])->middleware('permission:approve_vendors,admin')
                    ->whereNumber('id')
                    ->name('reject');

                Route::post('/{id}/suspend', [
                    AdminVendorController::class,
                    'suspend'
                ])->middleware('permission:suspend_vendors,admin')
                    ->whereNumber('id')
                    ->name('suspend');

                Route::post('/{id}/reactivate', [
                    AdminVendorController::class,
                    'reactivate'
                ])->middleware('permission:suspend_vendors,admin')
                    ->whereNumber('id')
                    ->name('reactivate');

                Route::post('/{id}/send-message', [\App\Http\Controllers\ManagementRepairController::class,'message'])->middleware(['permission:edit_vendors,admin','throttle:10,1,admin-staff-send-message'])
                    ->whereNumber('id')
                    ->name('send-message');

                // Staff management

                Route::post('/{id}/staff/bulk-action', [
                    AdminVendorController::class,
                    'staffBulkAction'
                ])->middleware('permission:edit_vendors,admin')
                    ->whereNumber('id')
                    ->name('staff.bulk-action');

                Route::post('/staff/{id}/activate', [
                    AdminVendorController::class,
                    'activateStaff'
                ])->middleware('permission:edit_vendors,admin')
                    ->whereNumber('id')
                    ->name('staff.activate');

                Route::post('/staff/{id}/deactivate', [
                    AdminVendorController::class,
                    'deactivateStaff'
                ])->middleware('permission:edit_vendors,admin')
                    ->whereNumber('id')
                    ->name('staff.deactivate');

                Route::delete('/staff/{id}', [
                    AdminVendorController::class,
                    'deleteStaff'
                ])->middleware('permission:delete_vendors,admin')
                    ->whereNumber('id')
                    ->name('staff.delete');
            });

        // ==================== CATEGORIES ====================

        // Category Routes
        Route::prefix('categories')->name('categories.')->group(function () {
            // Request management routes (must come before resource)
            Route::get('/requests', [CategoryController::class, 'pendingRequests'])->name('requests');
            Route::get('/requests/{id}', [CategoryController::class, 'viewRequest'])->name('requests.show');
            Route::post('/requests/{id}/approve', [CategoryController::class, 'approveRequest'])->name('requests.approve');
            Route::post('/requests/{id}/reject', [CategoryController::class, 'rejectRequest'])->name('requests.reject');
            Route::delete('/requests/{id}', [CategoryController::class, 'deleteRequest'])->name('requests.delete');
            Route::post('/requests/bulk-action', [CategoryController::class, 'bulkRequestAction'])->name('requests.bulk-action');

            // Analytics
            Route::get('/analytics', [CategoryController::class, 'analytics'])->name('analytics');

            // Bulk action
            Route::post('/bulk-action', [CategoryController::class, 'bulkAction'])->name('bulk-action');

            // Toggle routes
            Route::post('/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{category}/toggle-menu', [CategoryController::class, 'toggleMenu'])->name('toggle-menu');
            Route::post('/{category}/toggle-featured', [CategoryController::class, 'toggleFeatured'])->name('toggle-featured');
            Route::post('/{category}/toggle-popular', [CategoryController::class, 'togglePopular'])->name('toggle-popular');

            // Subcategories
            Route::get('/{category}/subcategories', [CategoryController::class, 'getSubcategories'])->name('subcategories.by-category');
            Route::post('/categories/get-names', [CategoryController::class, 'getNames'])->name('get-names');
        });

        // Resource route for categories (must come after custom routes)
        Route::resource('categories', CategoryController::class);

        // ==================== SIZE ROUTES ====================
        Route::prefix('sizes')->name('sizes.')->group(function () {

            // Request management routes (must come before resource)
            Route::get('/requests', [SizeController::class, 'pendingRequests'])->name('requests');
            Route::get('/requests/{id}', [SizeController::class, 'viewRequest'])->name('requests.show');
            Route::post('/requests/{id}/approve', [SizeController::class, 'approveRequest'])->name('requests.approve');
            Route::post('/requests/{id}/reject', [SizeController::class, 'rejectRequest'])->name('requests.reject');
            Route::delete('/requests/{id}', [SizeController::class, 'deleteRequest'])->name('requests.delete');
            Route::post('/requests/bulk-action', [SizeController::class, 'bulkRequestAction'])->name('requests.bulk-action');

            // Analytics
            Route::get('/analytics', [SizeController::class, 'analytics'])->name('analytics');

            // Bulk action
            Route::post('/bulk-action', [SizeController::class, 'bulkAction'])->name('bulk-action');

            // Toggle routes
            Route::post('/{size}/toggle-status', [SizeController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{size}/toggle-featured', [SizeController::class, 'toggleFeatured'])->name('toggle-featured');
            Route::post('/{size}/toggle-popular', [SizeController::class, 'togglePopular'])->name('toggle-popular');
        });

        // Resource route for sizes (must come after custom routes)
        Route::resource('sizes', SizeController::class);

        // Color Routes
        Route::prefix('colors')->name('colors.')->group(function () {
            // Request management routes (must come before resource)
            Route::get('/requests', [ColorController::class, 'pendingRequests'])->name('requests');
            Route::get('/requests/{id}', [ColorController::class, 'viewRequest'])->name('requests.show');
            Route::post('/requests/{id}/approve', [ColorController::class, 'approveRequest'])->name('requests.approve');
            Route::post('/requests/{id}/reject', [ColorController::class, 'rejectRequest'])->name('requests.reject');
            Route::delete('/requests/{id}', [ColorController::class, 'deleteRequest'])->name('requests.delete');
            Route::post('/requests/bulk-action', [ColorController::class, 'bulkRequestAction'])->name('requests.bulk-action');

            // Analytics
            Route::get('/analytics', [ColorController::class, 'analytics'])->name('analytics');

            // Bulk action
            Route::post('/bulk-action', [ColorController::class, 'bulkAction'])->name('bulk-action');

            // Toggle routes
            Route::post('/{color}/toggle-status', [ColorController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{color}/toggle-featured', [ColorController::class, 'toggleFeatured'])->name('toggle-featured');
            Route::post('/{color}/toggle-popular', [ColorController::class, 'togglePopular'])->name('toggle-popular');
        });

        // Resource route for colors (must come after custom routes)
        Route::resource('colors', ColorController::class);

        // ==================== BRANDS ====================

        // Brand Routes (following same pattern as Category routes)
        Route::prefix('brands')->name('brands.')->group(function () {

            // Request management routes (must come before resource)
            Route::get('/requests', [BrandController::class, 'pendingRequests'])->name('requests');
            Route::get('/requests/{id}', [BrandController::class, 'viewRequest'])->name('requests.show');
            Route::post('/requests/{id}/approve', [BrandController::class, 'approveRequest'])->name('requests.approve');
            Route::post('/requests/{id}/reject', [BrandController::class, 'rejectRequest'])->name('requests.reject');
            Route::delete('/requests/{id}', [BrandController::class, 'deleteRequest'])->name('requests.delete');
            Route::post('/requests/bulk-action', [BrandController::class, 'bulkRequestAction'])->name('requests.bulk-action');

            // Analytics
            Route::get('/analytics', [BrandController::class, 'analytics'])->name('analytics');

            // Export
            Route::get('/export', [BrandController::class, 'export'])->name('export');

            // Bulk action
            Route::post('/bulk-action', [BrandController::class, 'bulkAction'])->name('bulk-action');

            // AJAX route for getting brands by category
            Route::get('/by-category/{categoryId}', [BrandController::class, 'getBrandsByCategory'])->name('by-category');

            // Toggle routes
            Route::post('/{brand}/toggle-status', [BrandController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{brand}/toggle-featured', [BrandController::class, 'toggleFeatured'])->name('toggle-featured');
        });

        // Resource route for brands (must come after custom routes)
        Route::resource('brands', BrandController::class);

        // ==================== ATTRIBUTE GROUP ROUTES ====================
        Route::prefix('attribute-groups')->name('attribute-groups.')->group(function () {
            // Request management routes
            Route::get('/requests', [AttributeGroupController::class, 'pendingRequests'])->name('requests');
            Route::get('/requests/{id}', [AttributeGroupController::class, 'viewRequest'])->name('requests.show');
            Route::post('/requests/{id}/approve', [AttributeGroupController::class, 'approveRequest'])->name('requests.approve');
            Route::post('/requests/{id}/reject', [AttributeGroupController::class, 'rejectRequest'])->name('requests.reject');
            Route::delete('/requests/{id}', [AttributeGroupController::class, 'deleteRequest'])->name('requests.delete');
            Route::post('/requests/bulk-action', [AttributeGroupController::class, 'bulkRequestAction'])->name('requests.bulk-action');

            // Analytics
            Route::get('/analytics', [AttributeGroupController::class, 'analytics'])->name('analytics');

            // Bulk action
            Route::post('/bulk-action', [AttributeGroupController::class, 'bulkAction'])->name('bulk-action');

            // Toggle routes
            Route::post('/{group}/toggle-status', [AttributeGroupController::class, 'toggleStatus'])->name('toggle-status');
        });

        Route::resource('attribute-groups', AttributeGroupController::class);

        // ==================== ATTRIBUTE ROUTES ====================
        Route::prefix('attributes')->name('attributes.')->group(function () {
            // Request management routes
            Route::get('/requests', [AttributeController::class, 'pendingRequests'])->name('requests');
            Route::get('/requests/{id}', [AttributeController::class, 'viewRequest'])->name('requests.show');
            Route::post('/requests/{id}/approve', [AttributeController::class, 'approveRequest'])->name('requests.approve');
            Route::post('/requests/{id}/reject', [AttributeController::class, 'rejectRequest'])->name('requests.reject');
            Route::delete('/requests/{id}', [AttributeController::class, 'deleteRequest'])->name('requests.delete');
            Route::post('/requests/bulk-action', [AttributeController::class, 'bulkRequestAction'])->name('requests.bulk-action');

            // Value request routes
            Route::get('/value-requests', [AttributeController::class, 'valueRequests'])->name('value-requests');
            Route::get('/value-requests/{id}', [AttributeController::class, 'viewValueRequest'])->name('value-requests.show');
            Route::post('/value-requests/{id}/approve', [AttributeController::class, 'approveValueRequest'])->name('value-requests.approve');
            Route::post('/value-requests/{id}/reject', [AttributeController::class, 'rejectValueRequest'])->name('value-requests.reject');
            Route::delete('/value-requests/{id}', [AttributeController::class, 'deleteValueRequest'])->name('value-requests.delete');
            Route::post('/value-requests/bulk-action', [AttributeController::class, 'bulkValueRequestAction'])->name('value-requests.bulk-action');

            // Values management
            Route::get('/{attribute}/values', [AttributeController::class, 'manageValues'])->name('values');
            Route::post('/{attribute}/values', [AttributeController::class, 'storeValue'])->name('values.store');
            Route::put('/values/{value}', [AttributeController::class, 'updateValue'])->name('values.update');
            Route::delete('/values/{value}', [AttributeController::class, 'destroyValue'])->name('values.destroy');
            Route::post('/values/reorder', [AttributeController::class, 'reorderValues'])->name('values.reorder');

            // Analytics
            Route::get('/analytics', [AttributeController::class, 'analytics'])->name('analytics');
            Route::get('/analytics/{attribute}', [AttributeController::class, 'attributeAnalytics'])->name('analytics.show');

            // Bulk action
            Route::post('/bulk-action', [AttributeController::class, 'bulkAction'])->name('bulk-action');

            // Toggle routes
            Route::post('/{attribute}/toggle-status', [AttributeController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{attribute}/toggle-featured', [AttributeController::class, 'toggleFeatured'])->name('toggle-featured');
            Route::post('/{attribute}/toggle-filterable', [AttributeController::class, 'toggleFilterable'])->name('toggle-filterable');

            // Get attributes by category (for AJAX)
            Route::post('/by-categories', [AttributeController::class, 'getByCategories'])->name('by-categories');

            // For single category (GET) - use this for other purposes
            Route::get('/by-category/{category}', [AttributeController::class, 'getByCategory'])->name('by-category');
        });

        Route::resource('attributes', AttributeController::class);

        // Product routes: static endpoints before resource routes.
        Route::prefix('products')->name('products.')->group(function () {
            Route::get('/analytics', [ProductController::class, 'analytics'])->name('analytics');
            Route::get('/export-low-stock', [ProductController::class, 'exportLowStock'])->name('export-low-stock');
            Route::get('/get-fresh-data', [\App\Http\Controllers\ManagementRepairController::class,'refreshProducts'])->middleware('permission:view_all_products,admin')->name('get-fresh-data');
            Route::get('/{product}/analytics', [ProductController::class, 'analytics'])->name('analytics.show');
            Route::post('/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{product}/toggle-featured', [ProductController::class, 'toggleFeatured'])->name('toggle-featured');
            Route::post('/{product}/approve', [ProductController::class, 'approveProduct'])->name('approve');
            Route::post('/{product}/reject', [ProductController::class, 'rejectProduct'])->name('reject');
            Route::post('/bulk-action', [ProductController::class, 'bulkAction'])->name('bulk-action');
        });
        Route::resource('products', ProductController::class);

        Route::get('/discounts/analytics', [\App\Http\Controllers\Admin\DiscountController::class, 'analytics'])->name('discounts.analytics');
        Route::post('/discounts/{discount}/toggle-status', [\App\Http\Controllers\Admin\DiscountController::class, 'toggleStatus'])->name('discounts.toggle-status');
        Route::post('/discounts/bulk-action', [\App\Http\Controllers\Admin\DiscountController::class, 'bulkAction'])->name('discounts.bulk-action');
        Route::get('/products/{product}/discounts', [\App\Http\Controllers\Admin\DiscountController::class, 'getProductDiscounts'])->name('products.discounts');
        Route::get('/discounts/attribute-values/{attributeId}', [\App\Http\Controllers\Admin\DiscountController::class, 'getAttributeValues'])->name('discounts.attribute-values');
        Route::resource('discounts', \App\Http\Controllers\Admin\DiscountController::class);

        Route::post('/colors/quick-store', [ColorController::class, 'quickStore'])->middleware('permission:create_colors,admin')->name('colors.quick-store');
        Route::post('/sizes/quick-store', [SizeController::class, 'quickStore'])->middleware('permission:create_sizes,admin')->name('sizes.quick-store');
        Route::post('/categories/quick-store', [CategoryController::class, 'quickStore'])->name('categories.quick-store');
        Route::post('/attributes/quick-store', [AttributeController::class, 'quickStore'])->name('attributes.quick-store');
        Route::post('/attribute-values/quick-store', [AttributeValueController::class, 'quickStore'])->name('attribute-values.quick-store');

        //  Route::resource('discounts', App\Http\Controllers\Admin\DiscountController::class);

        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});

Route::prefix('marketplace')->name('vendor.')->group(function () {

    // Guest Routes (Not logged in as vendor)
    Route::middleware('vendor.guest')->group(function () {
        Route::get('become-seller', [VendorAuthController::class, 'showRegisterForm'])->name('register');
        Route::post('register', [VendorAuthController::class, 'register'])->middleware('throttle:5,1,vendor-register-submit')->name('register.submit');
        Route::get('/', [VendorAuthController::class, 'showLoginForm'])->name('login');
        Route::post('login', [VendorAuthController::class, 'login'])->middleware('throttle:20,1,vendor-login-submit')->name('login.submit');
        // Route::post('logout', [VendorAuthController::class, 'logout'])->name('logout');
        // Password Reset Routes
        Route::get('forgot-password', [VendorForgotPasswordController::class, 'showForgotForm'])->name('password.request');
        Route::post('forgot-password', [VendorForgotPasswordController::class, 'sendResetLink'])->middleware('throttle:5,1,vendor-password-email')->name('password.email');
        Route::get('reset-password/{token}', [VendorResetPasswordController::class, 'showResetForm'])->name('password.reset');
        Route::post('reset-password', [VendorResetPasswordController::class, 'reset'])->middleware('throttle:5,1,vendor-password-update')->name('password.update');
    });

    // Authenticated Vendor Routes
    Route::middleware('vendor.auth')->group(function () {
        Route::get('/product-inline/lookup',[\App\Http\Controllers\ProductInlineCatalogController::class,'lookup'])->middleware(['vendor.verified','throttle:60,1'])->name('product-inline.lookup');
        Route::middleware(['vendor.verified','throttle:30,1'])->group(function(){
            Route::get('/wholesale-contacts',[\App\Http\Controllers\Vendor\WholesaleContactController::class,'index'])->name('wholesale-contacts.index');
            Route::get('/wholesale-contacts/search',[\App\Http\Controllers\Vendor\WholesaleContactController::class,'search'])->name('wholesale-contacts.search');
            Route::post('/wholesale-contacts',[\App\Http\Controllers\Vendor\WholesaleContactController::class,'save'])->name('wholesale-contacts.save');
            Route::delete('/wholesale-contacts/{id}',[\App\Http\Controllers\Vendor\WholesaleContactController::class,'destroy'])->whereNumber('id')->name('wholesale-contacts.destroy');
        });
        if (config('storefront.enabled')) {
            Route::get('/storefront-builder/product-details', [\App\Http\Controllers\StorefrontProductDesignController::class,'index'])->middleware('vendor.verified')->name('storefront-products.index');
            Route::get('/storefront-builder/product-details/{id}', [\App\Http\Controllers\StorefrontProductDesignController::class,'edit'])->whereNumber('id')->middleware('vendor.verified')->name('storefront-products.edit');
            Route::post('/storefront-builder/product-details/{id}', [\App\Http\Controllers\StorefrontProductDesignController::class,'save'])->whereNumber('id')->middleware('throttle:20,1')->middleware('vendor.verified')->name('storefront-products.save');
            Route::get('/storefront-builder/product-reference/{design}', [\App\Http\Controllers\StorefrontProductDesignController::class,'reference'])->middleware('vendor.verified')->name('storefront-products.reference');
            Route::get('/storefront-builder/product-tags', [\App\Http\Controllers\StorefrontProductTagController::class,'index'])->middleware('vendor.verified')->name('storefront-tags.index');
            Route::post('/storefront-builder/product-tags', [\App\Http\Controllers\StorefrontProductTagController::class,'store'])->middleware('throttle:20,1')->middleware('vendor.verified')->name('storefront-tags.store');
            Route::put('/storefront-builder/product-tags/{id}', [\App\Http\Controllers\StorefrontProductTagController::class,'update'])->whereNumber('id')->middleware('throttle:30,1')->middleware('vendor.verified')->name('storefront-tags.update');
            Route::post('/storefront-builder/product-details/{id}/tags', [\App\Http\Controllers\StorefrontProductTagController::class,'storeForProduct'])->whereNumber('id')->middleware('throttle:20,1')->middleware('vendor.verified')->name('storefront-tags.product');
        }

        Route::post('/email-verification', [\App\Http\Controllers\PanelEmailVerificationController::class,'send'])->middleware('throttle:3,1')->name('email.send');
        Route::get('/email-verification/{id}/{hash}', [\App\Http\Controllers\PanelEmailVerificationController::class,'verify'])->middleware(['signed','throttle:10,1'])->whereNumber('id')->name('email.verify');
        
        Route::get('/notifications/feed', [\App\Http\Controllers\NotificationCenterController::class,'feed'])->middleware('throttle:60,1,vendor-notifications-feed')->name('notifications.feed');
        Route::post('/notifications/socket-auth', [\App\Http\Controllers\NotificationCenterController::class,'socketAuth'])->middleware('throttle:30,1,vendor-notifications-socket-auth')->name('notifications.socket-auth');
        Route::get('/notification-preferences', [\App\Http\Controllers\NotificationPreferencesController::class,'index'])->middleware('throttle:30,1,vendor-notifications-preferences')->name('notifications.preferences');
        Route::post('/notification-preferences', [\App\Http\Controllers\NotificationPreferencesController::class,'update'])->middleware('throttle:30,1,vendor-notifications-preferences-update')->name('notifications.preferences.update');
        Route::get('/notifications', [\App\Http\Controllers\NotificationCenterController::class,'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationCenterController::class,'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationCenterController::class,'read'])->whereUuid('id')->name('notifications.read');
        Route::middleware('vendor.verified')->group(function(){
        Route::get('/shop-coupons', [\App\Http\Controllers\Vendor\ShopCouponController::class,'index'])->middleware('vendor.permission:view_discounts')->name('shop-coupons.index');
        Route::post('/shop-coupons', [\App\Http\Controllers\Vendor\ShopCouponController::class,'store'])->middleware('vendor.permission:create_discounts')->name('shop-coupons.store');
        Route::patch('/shop-coupons/{coupon}', [\App\Http\Controllers\Vendor\ShopCouponController::class,'update'])->whereNumber('coupon')->middleware('vendor.permission:edit_discounts')->name('shop-coupons.update');
        Route::post('/shop-coupons/{coupon}/enable', [\App\Http\Controllers\Vendor\ShopCouponController::class,'enable'])->whereNumber('coupon')->middleware('vendor.permission:edit_discounts')->name('shop-coupons.enable');
        Route::post('/shop-coupons/{coupon}/disable', [\App\Http\Controllers\Vendor\ShopCouponController::class,'disable'])->whereNumber('coupon')->middleware('vendor.permission:edit_discounts')->name('shop-coupons.disable');
        Route::get('/inventory', [\App\Http\Controllers\InventoryController::class,'index'])->middleware('vendor.permission:view_products')->name('inventory.index');
        Route::post('/inventory/adjust', [\App\Http\Controllers\InventoryController::class,'adjust'])->middleware('vendor.permission:view_products')->name('inventory.adjust');
            Route::get('/payment-gateway', [\App\Http\Controllers\ShopGatewayController::class,'vendorIndex'])->name('gateway.index');
            Route::post('/payment-gateway/preferences', [\App\Http\Controllers\ShopGatewayController::class,'preferences'])->middleware('throttle:5,1,vendor-gateway-preferences')->name('gateway.preferences');
            Route::get('/billing/commission.pdf',[\App\Http\Controllers\ShopBillingController::class,'vendorCommissionPdf'])->middleware('throttle:10,1')->name('billing.commission.pdf');
        Route::get('/billing/commission.csv', [\App\Http\Controllers\ShopBillingController::class,'vendorCommission'])->name('billing.commission');
            Route::get('/billing/receipt/{id}', [\App\Http\Controllers\ShopBillingController::class,'vendorReceipt'])->whereNumber('id')->name('billing.receipt');
            Route::get('/billing', [\App\Http\Controllers\ShopBillingController::class,'vendorIndex'])->name('billing.index');
            Route::post('/billing/recurring', [\App\Http\Controllers\ShopBillingController::class,'recurring'])->middleware('throttle:5,1,vendor-billing-recurring')->name('billing.recurring');
            Route::post('/billing/recurring/cancel', [\App\Http\Controllers\ShopBillingController::class,'cancelRecurring'])->middleware('throttle:5,1,vendor-billing-recurring-cancel')->name('billing.recurring.cancel');
            Route::post('/billing/select', [\App\Http\Controllers\ShopBillingController::class,'select'])->name('billing.select');
            Route::post('/billing/{id}/pay', [\App\Http\Controllers\ShopBillingController::class,'pay'])->whereNumber('id')->middleware('throttle:10,1,vendor-billing-pay')->name('billing.pay');
            Route::post('/billing/{id}/verify', [\App\Http\Controllers\ShopBillingController::class,'verify'])->whereNumber('id')->middleware('throttle:20,1,vendor-billing-verify')->name('billing.verify');
            Route::post('/billing/cancel', [\App\Http\Controllers\ShopBillingController::class,'cancel'])->name('billing.cancel');
        });
        // Dashboard
        Route::get('/dashboard', [
            VendorDashboardController::class,
            'index'
        ])->middleware('vendor.permission:view_dashboard')
            ->name('dashboard');

        Route::post('phone/send', [\App\Http\Controllers\Vendor\VendorPhoneController::class, 'send'])->middleware(['auth:vendor','throttle:6,1,vendor-phone-send'])->block(20,20)->name('phone.send');
        Route::post('phone/confirm', [\App\Http\Controllers\Vendor\VendorPhoneController::class, 'confirm'])->middleware(['auth:vendor','throttle:10,1,vendor-phone-confirm'])->block(20,20)->name('phone.confirm');
        Route::post('bank/ifsc-check', [VendorApprovedController::class, 'checkIfsc'])->middleware(['auth:vendor','throttle:15,1,vendor-ifsc-check'])->name('bank.ifsc-check');
        Route::post('tax/check', [VendorApprovedController::class, 'checkTaxIdentifiers'])->middleware(['auth:vendor','throttle:10,1,vendor-tax-check'])->name('tax.check');

        Route::post('location/search', [\App\Http\Controllers\Vendor\MapLookupController::class, 'lookup'])->middleware(['auth:vendor','throttle:30,1,vendor-map'])->name('location.search');
        Route::get('location/postal-code/{pin}', [\App\Http\Controllers\Vendor\PostalCodeController::class, 'show'])->middleware(['auth:vendor','throttle:30,1,vendor-postal'])->where('pin', '[1-9][0-9]{5}')->name('location.postal-code');

        Route::get('complete-profile', [
            VendorApprovedController::class,
            'showCompleteForm'
        ])->middleware('vendor.permission:complete_profile')
            ->name('complete-profile');

        Route::post('complete-profile', [
            VendorApprovedController::class,
            'saveTab'
        ])->middleware('vendor.permission:complete_profile')
            ->name('profile.save-tab');

        Route::post('/logout', [
            VendorAuthController::class,
            'logout'
        ])->name('logout');

        Route::get('/request-audit', [\App\Http\Controllers\RequestAuditController::class, 'index'])->middleware('vendor.verified')->name('request-audit');
        Route::middleware('vendor.verified')->prefix('activity-logs')->name('activity-logs.')->group(function () {
            Route::get('/', [VendorActivityLogController::class, 'index'])->name('index');
            Route::get('/{id}', [VendorActivityLogController::class, 'show'])->name('show');
            Route::get('/export/csv', [VendorActivityLogController::class, 'export'])->name('export');
        });

        Route::prefix('profile')->name('profile.')->group(function () {
            Route::get('/', [VendorProfileController::class, 'index'])->name('index');
            Route::get('/edit', [VendorProfileController::class, 'edit'])->name('edit');
            Route::put('update', [VendorProfileController::class, 'update'])->name('update');
            Route::get('/change-password', [VendorProfileController::class, 'changePassword'])->name('change-password');
            Route::post('/update-password', [VendorProfileController::class, 'updatePassword'])->name('update-password');
        });

        Route::get('location/states/{countryId}', [VendorProfileController::class, 'getStates'])->name('location.states');
        Route::get('location/cities/{stateId}', function () {
            return response()->json([]);
        })->name('location.cities');
        Route::get('vendor/location/phone-code/{countryId}', [VendorProfileController::class, 'getPhoneCode'])->name('admin.location.phone-code');
        Route::get('location/phone-code/{countryId}', [VendorProfileController::class, 'getPhoneCode'])->name('location.phone-code');

        Route::get('/verification-documents/{id}/download', [VerificationDocumentController::class, 'vendorDownload'])
            ->whereNumber('id')->name('verification-documents.download');

        // ==================== STAFF MANAGEMENT ====================

        Route::middleware('vendor.verified')
            ->prefix('staff')
            ->name('staff.')
            ->group(function () {

                Route::get('/', [
                    VendorUserController::class,
                    'index'
                ])->name('index');

                Route::get('/create', [
                    VendorUserController::class,
                    'create'
                ])->name('create');

                Route::post('/', [
                    VendorUserController::class,
                    'store'
                ])->name('store');

                Route::post('/bulk-action', [
                    VendorUserController::class,
                    'bulkAction'
                ])->name('bulk-action');

                Route::get('/{id}', [
                    VendorUserController::class,
                    'show'
                ])->whereNumber('id')->name('show');

                Route::get('/{id}/edit', [
                    VendorUserController::class,
                    'edit'
                ])->whereNumber('id')->name('edit');

                Route::put('/{id}', [
                    VendorUserController::class,
                    'update'
                ])->whereNumber('id')->name('update');

                Route::delete('/{id}', [
                    VendorUserController::class,
                    'destroy'
                ])->whereNumber('id')->name('destroy');

                Route::post('/{id}/toggle-status', [
                    VendorUserController::class,
                    'toggleStatus'
                ])->whereNumber('id')->name('toggle-status');

                Route::post('/{id}/activate', [
                    VendorUserController::class,
                    'activate'
                ])->whereNumber('id')->name('activate');

                Route::post('/{id}/deactivate', [
                    VendorUserController::class,
                    'deactivate'
                ])->whereNumber('id')->name('deactivate');

                Route::post('/{id}/resend-invitation', [\App\Http\Controllers\ManagementRepairController::class,'invitation'])->middleware(['vendor.permission:create_staff','throttle:5,1,vendor-staff-resend-invitation'])
                    ->whereNumber('id')
                    ->name('resend-invitation');
            });

        // ==================== USERS ====================
        Route::middleware('vendor.verified')
            ->prefix('users')
            ->name('users.')
            ->group(function () {
                Route::resource('/', VendorUserController::class);
                Route::post('/{user}/activate', [VendorUserController::class, 'activate'])->name('activate');
                Route::post('/{user}/deactivate', [VendorUserController::class, 'deactivate'])->name('deactivate');
                Route::post('/bulk-action', [VendorUserController::class, 'bulkAction'])->name('bulk-action');
            });

        // ==================== ROLES AND PERMISSIONS ====================

        Route::middleware([
            'vendor.verified',
            'vendor.protect-permissions',
        ])->group(function () {

            Route::resource(
                'roles',
                VendorRoleController::class
            );

            Route::get('/roles/{role}/assign-permissions', [
                VendorRoleController::class,
                'assignPermissions'
            ])->name('roles.assign-permissions');

            Route::post('/roles/{role}/sync-permissions', [
                VendorRoleController::class,
                'syncPermissions'
            ])->name('roles.sync-permissions');

            Route::post('/roles/bulk-action', [
                VendorRoleController::class,
                'bulkAction'
            ])->name('roles.bulk-action');

            Route::resource(
                'permissions',
                VendorPermissionController::class
            );

            Route::post('/permissions/bulk-action', [
                VendorPermissionController::class,
                'bulkAction'
            ])->name('permissions.bulk-action');
        });

        // ==================== CATEGORIES ====================

        // Category Routes
        Route::middleware('vendor.verified')->prefix('categories')->name('categories.')->group(function () {
            // View categories
            Route::get('/', [VendorCategoryController::class, 'index'])->name('index');
            Route::get('/requests', [VendorCategoryController::class, 'myRequests'])->name('requests.index');
            Route::get('/{id}', [VendorCategoryController::class, 'show'])->whereNumber('id')->name('show');

            // Category requests

            Route::get('/request/create', [VendorCategoryController::class, 'createRequest'])->name('request.create');
            Route::post('/request', [VendorCategoryController::class, 'storeRequest'])->name('request.store');

            Route::get('/requests/{id}', [VendorCategoryController::class, 'showRequest'])->name('requests.show');
            Route::delete('/requests/{id}', [VendorCategoryController::class, 'cancelRequest'])->name('requests.cancel');

            // AJAX endpoints
            Route::get('/{category}/subcategories', [VendorCategoryController::class, 'getSubcategories'])->name('subcategories.by-category');
            Route::post('/categories/get-names', [VendorCategoryController::class, 'getNames'])->name('get-names');

            Route::get('/tree', [VendorCategoryController::class, 'getCategoryTree'])->name('tree');
        });

        // ==================== SIZE ROUTES ====================
        Route::middleware('vendor.verified')->prefix('sizes')->name('sizes.')->group(function () {
            // View sizes
            Route::get('/', [VendorSizeController::class, 'index'])->name('index');
            Route::get('/requests', [VendorSizeController::class, 'myRequests'])->name('requests.index');
            Route::get('/{id}', [VendorSizeController::class, 'show'])->whereNumber('id')->name('show');

            // Size requests
            Route::get('/request/create', [VendorSizeController::class, 'createRequest'])->name('request.create');
            Route::post('/request', [VendorSizeController::class, 'storeRequest'])->name('request.store');
            Route::get('/requests/{id}', [VendorSizeController::class, 'showRequest'])->name('requests.show');
            Route::delete('/requests/{id}', [VendorSizeController::class, 'cancelRequest'])->name('requests.cancel');

            // AJAX endpoints
            Route::get('/by-category/{categoryId}', [VendorSizeController::class, 'getSizesByCategory'])->name('by-category');
        });

        // Color Routes (Read-only for vendors)
        Route::middleware('vendor.verified')->prefix('colors')->name('colors.')->group(function () {
            // View colors
            Route::get('/', [VendorColorController::class, 'index'])->name('index');
            Route::get('/requests', [VendorColorController::class, 'myRequests'])->name('requests.index');
            Route::get('/{id}', [VendorColorController::class, 'show'])->whereNumber('id')->name('show');

            // Color requests
            Route::get('/request/create', [VendorColorController::class, 'createRequest'])->name('request.create');
            Route::post('/request', [VendorColorController::class, 'storeRequest'])->name('request.store');
            Route::get('/requests/{id}', [VendorColorController::class, 'showRequest'])->name('requests.show');
            Route::delete('/requests/{id}', [VendorColorController::class, 'cancelRequest'])->name('requests.cancel');
        });

        // ==================== ATTRIBUTE GROUP ROUTES ====================
        // Attribute Routes (Read-only for vendors)
        Route::middleware('vendor.verified')->prefix('attributes')->name('attributes.')->group(function () {
            // View attributes
            Route::get('/', [VendorAttributeController::class, 'index'])->name('index');
            Route::get('/requests', [VendorAttributeController::class, 'myRequests'])->name('requests.index');
            Route::get('/value-requests', [VendorAttributeController::class, 'myValueRequests'])->name('value-requests.index');
            Route::get('/{id}', [VendorAttributeController::class, 'show'])->whereNumber('id')->name('show');

            // Attribute requests
            Route::get('/request/create', [VendorAttributeController::class, 'createRequest'])->name('request.create');
            Route::post('/request', [VendorAttributeController::class, 'storeRequest'])->name('request.store');
            Route::get('/requests/{id}', [VendorAttributeController::class, 'showRequest'])->name('requests.show');
            Route::delete('/requests/{id}', [VendorAttributeController::class, 'cancelRequest'])->name('requests.cancel');

            // Attribute value requests

            Route::get('/value-request/create', [VendorAttributeController::class, 'createValueRequest'])->name('value-request.create');
            Route::post('/value-request', [VendorAttributeController::class, 'storeValueRequest'])->name('value-request.store');
            Route::get('/value-requests/{id}', [VendorAttributeController::class, 'showValueRequest'])->name('value-requests.show');
            Route::delete('/value-requests/{id}', [VendorAttributeController::class, 'cancelValueRequest'])->name('value-requests.cancel');

            // AJAX endpoints
            Route::get('/by-category/{categoryId}', [VendorAttributeController::class, 'getAttributesByCategory'])->name('by-category');
            Route::get('/values/{attributeId}', [VendorAttributeController::class, 'getAttributeValues'])->name('values');

            Route::post('/by-categories', [VendorAttributeController::class, 'getByCategories'])->name('by-categories');
        });

        // ==================== BRANDS (VENDOR) ====================

        // Brand Routes (same pattern as categories)
        Route::middleware('vendor.verified')->prefix('brands')->name('brands.')->group(function () {
            // View brands
            Route::get('/', [VendorBrandController::class, 'index'])->name('index');
            Route::get('/requests', [VendorBrandController::class, 'myRequests'])->name('requests.index');
            Route::get('/{id}', [VendorBrandController::class, 'show'])->whereNumber('id')->name('show');

            // Brand requests
            Route::get('/request/create', [VendorBrandController::class, 'createRequest'])->name('request.create');
            Route::post('/request', [VendorBrandController::class, 'storeRequest'])->name('request.store');

            Route::get('/requests/{id}', [VendorBrandController::class, 'showRequest'])->name('requests.show');
            Route::delete('/requests/{id}', [VendorBrandController::class, 'cancelRequest'])->name('requests.cancel');

            // AJAX endpoints
            Route::get('/by-category/{categoryId}', [VendorBrandController::class, 'getBrandsByCategory'])->name('by-category');
            Route::get('/all', [VendorBrandController::class, 'getAllBrands'])->name('all');
        });

        Route::get('/finance/statement.pdf',[\App\Http\Controllers\SettlementController::class,'vendorPdf'])->middleware(['vendor.verified','vendor.permission:view_withdrawals','throttle:10,1'])->name('finance.pdf');
        Route::get('/finance/statement', [\App\Http\Controllers\SettlementController::class,'vendorStatement'])->middleware(['vendor.verified','vendor.permission:view_withdrawals'])->name('finance.statement');
        Route::get('/finance', [\App\Http\Controllers\SettlementController::class,'vendorIndex'])->middleware(['vendor.verified','vendor.permission:view_withdrawals'])->name('finance.index');
        Route::get('/payments', [\App\Http\Controllers\Vendor\PaymentController::class,'index'])->middleware(['vendor.verified','vendor.permission:view_orders'])->name('payments.index');
        Route::get('/customers', [\App\Http\Controllers\Vendor\CustomerController::class,'index'])->middleware(['vendor.verified','vendor.permission:view_orders'])->name('customers.index');
        Route::get('/customers/guests',[\App\Http\Controllers\GuestCustomerDirectoryController::class,'index'])->middleware(['vendor.verified','vendor.permission:view_orders'])->name('customers.guests');
        Route::get('/customers/{user}', [\App\Http\Controllers\Vendor\CustomerController::class,'show'])->whereNumber('user')->middleware(['vendor.verified','vendor.permission:view_orders'])->name('customers.show');
        Route::get('/orders', [\App\Http\Controllers\Vendor\VendorOrderController::class,'index'])->middleware(['vendor.verified','vendor.permission:view_orders'])->name('orders');
        Route::get('/orders/{order}/receipt',[\App\Http\Controllers\OrderReceiptController::class,'download'])->middleware(['vendor.verified','vendor.permission:view_orders','throttle:15,1'])->name('orders.receipt');
        Route::get('/orders/{order}', [\App\Http\Controllers\Vendor\VendorOrderController::class,'show'])->middleware(['vendor.verified','vendor.permission:view_orders'])->name('orders.show');
        Route::post('/orders/{order}/cancel', [\App\Http\Controllers\Vendor\VendorOrderController::class,'cancel'])->middleware(['vendor.verified','vendor.permission:view_orders','vendor.permission:update_order_status','throttle:10,1,vendor-order-cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/update-status', [\App\Http\Controllers\Vendor\VendorOrderController::class,'status'])->middleware(['vendor.verified','vendor.permission:view_orders','vendor.permission:update_order_status'])->name('orders.update-status');

        // Profile Management

        Route::get('product-questions', [\App\Http\Controllers\ProductQuestionController::class,'index'])->middleware('vendor.verified')->name('product-questions.index');
        Route::post('product-questions/{id}', [\App\Http\Controllers\ProductQuestionController::class,'update'])->middleware('vendor.verified')->whereNumber('id')->middleware('throttle:20,1,vendor-product-question-update')->name('product-questions.update');
        Route::get('exchanges', [\App\Http\Controllers\ExchangeManagementController::class,'index'])->middleware('vendor.verified')->name('exchanges.index');
        Route::get('exchanges/products', [\App\Http\Controllers\ExchangeManagementController::class,'products'])->middleware('vendor.verified')->name('exchanges.products');
        Route::post('exchanges/products/{id}', [\App\Http\Controllers\ExchangeManagementController::class,'productSave'])->whereNumber('id')->middleware(['vendor.verified','throttle:20,1,vendor-exchange-product'])->name('exchanges.products.save');
        Route::get('exchanges/{id}', [\App\Http\Controllers\ExchangeManagementController::class,'show'])->whereNumber('id')->middleware('vendor.verified')->name('exchanges.show');
        Route::post('exchanges/{id}', [\App\Http\Controllers\ExchangeManagementController::class,'update'])->whereNumber('id')->middleware(['vendor.verified','throttle:10,1,vendor-exchange-update'])->name('exchanges.update');
        Route::post('/shipping-settings', [\App\Http\Controllers\BasicShippingController::class,'vendorSave'])->middleware(['vendor.verified','vendor.permission:manage_store_settings','throttle:10,1,vendor-shipping'])->name('shipping.save');
        Route::post('/orders/{order}/tracking', [\App\Http\Controllers\BasicShippingController::class,'vendorTracking'])->middleware(['vendor.verified','vendor.permission:view_orders','vendor.permission:update_order_status'])->name('orders.tracking');
        // Shop Settings
        Route::post('/settings/delivery', [\App\Http\Controllers\Vendor\DeliverySettingsController::class,'save'])->middleware(['vendor.verified','vendor.permission:manage_store_settings','throttle:20,1'])->name('settings.delivery.save');
        Route::get('/settings/business-profile', [VendorApprovedController::class, 'verifiedProfile'])->middleware(['vendor.verified', 'vendor.permission:manage_store_settings'])->name('settings.business-profile');
        Route::post('/settings/business-profile', [VendorApprovedController::class, 'saveVerifiedProfile'])->middleware(['vendor.verified', 'vendor.permission:manage_store_settings', 'throttle:10,1,vendor-business-profile'])->name('settings.business-profile.save');
        Route::get('/settings', [\App\Http\Controllers\ManagementRepairController::class,'settings'])->middleware(['vendor.verified', 'vendor.permission:manage_store_settings'])->name('settings.edit');
        Route::put('/settings', [\App\Http\Controllers\ManagementRepairController::class,'updateSettings'])->middleware(['vendor.verified', 'vendor.permission:manage_store_settings'])->name('settings.update');

        // ==================== PRODUCTS (VENDOR) ====================

        // Product Routes
        Route::middleware('vendor.verified')->prefix('products')->name('products.')->group(function () {
            Route::get('/analytics', [VendorProductController::class, 'analytics'])->name('analytics');
            Route::get('/export-low-stock', [VendorProductController::class, 'exportLowStock'])->middleware('vendor.permission:export_products')->name('export-low-stock');

            // Toggle status
            Route::post('/bulk-action', [VendorProductController::class, 'bulkAction'])->name('bulk-action');
            Route::post('/{id}/toggle-status', [VendorProductController::class, 'toggleStatus'])->name('toggle-status');
        });
        Route::resource('products', VendorProductController::class)->middleware('vendor.verified');

        // Order Management
        // Route::get('/products', function () { abort(503, 'Module is under development.'); })->name('products');
        // Route::get('/orders/{order}', [VendorOrderController::class, 'show'])->name('orders.show');
        // Route::post('/orders/{order}/update-status', [VendorOrderController::class, 'updateStatus'])->name('orders.update-status');

        // // Staff Management (for vendors with multiple users)
        // Route::resource('staff', VendorStaffController::class);
        // Route::post('/staff/{staff}/toggle-status', [VendorStaffController::class, 'toggleStatus'])->name('staff.toggle-status');

        // Reports
        Route::get('/reports/sales', [VendorDashboardController::class, 'salesReport'])->middleware(['vendor.verified', 'vendor.permission:view_reports'])->name('reports.sales');
        Route::get('/reports/products', [\App\Http\Controllers\ManagementRepairController::class,'products'])->middleware(['vendor.verified', 'vendor.permission:view_reports'])->name('reports.products');

        // Analytics
        Route::get('/analytics', [\App\Http\Controllers\EngagementController::class,'analytics'])->middleware(['vendor.verified', 'vendor.permission:view_analytics'])->name('analytics');

        // Payouts
        Route::get('/payouts', [VendorDashboardController::class, 'payouts'])->middleware(['vendor.verified', 'vendor.permission:view_withdrawals'])->name('payouts');
    });
});

Route::get('get-states', function (Request $request) {
    return response()->json(\App\Models\State::where('country_id', $request->country_id)->get());
})->name('get.states');

Route::get('get-cities', function (Request $request) {
    return response()->json(\App\Models\City::where('state_id', $request->state_id)->get());
})->name('get.cities');

Route::get('get-subcategories', function (Request $request) {
    $category = \App\Models\Category::with('children')->find($request->category_id);
    abort_unless($category, 404);
    return response()->json($category->children);
})->name('get.subcategories');

// Public crawler endpoints; no customer authentication required.
Route::get('/sitemap.xml', [\App\Http\Controllers\Frontend\SitemapController::class, 'index'])->name('seo.sitemap.index');
Route::get('/sitemap-static.xml', [\App\Http\Controllers\Frontend\SitemapController::class, 'staticPages'])->name('seo.sitemap.static');
Route::get('/sitemap-{kind}-{page}.xml', [\App\Http\Controllers\Frontend\SitemapController::class, 'collection'])->where(['kind'=>'products|shops|pages','page'=>'[1-9][0-9]{0,4}'])->name('seo.sitemap.collection');
Route::get('/robots.txt', [\App\Http\Controllers\Frontend\SitemapController::class, 'robots'])->name('seo.robots');

Route::middleware(\App\Http\Middleware\ActiveCustomer::class)->name('frontend.')->group(function () {

    Route::get('/shops/{slug}', [FrontProductController::class,'shop'])->name('shops.show');
    // Home / product listing
    Route::get('/', [HomeController::class, 'index'])->name('home');
        if (config('storefront.enabled')) {
        Route::get('/storefront/products/{product:slug}', [\App\Http\Controllers\Frontend\StorefrontProductController::class,'show'])->name('storefront.products.show')->missing(fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Frontend\ProductSlugRedirectController::class)->redirect($request));
        Route::get('/storefront/stock-alerts/{alert}/confirm', [\App\Http\Controllers\Frontend\StorefrontStockAlertController::class,'confirm'])->whereNumber('alert')->middleware(['signed','throttle:30,1'])->name('storefront.stock-alert.confirm');
        Route::post('/storefront/products/{product}/stock-alert', [\App\Http\Controllers\Frontend\StorefrontStockAlertController::class,'store'])->middleware('throttle:5,1')->name('storefront.products.stock-alert');
        Route::post('/storefront/products/{product}/bundle', [\App\Http\Controllers\Frontend\StorefrontProductController::class,'bundle'])->middleware('throttle:20,1')->name('storefront.products.bundle');
        Route::get('/storefront', [\App\Http\Controllers\Frontend\StorefrontHomeController::class,'index'])->name('storefront.home');
        }

    // Products
    Route::get('/products', [FrontProductController::class, 'index'])->name('products.index');
    Route::post('/products/{id}/share-event', [\App\Http\Controllers\EngagementController::class,'share'])->whereNumber('id')->middleware('throttle:30,1,frontend-share-event')->name('share-event');
    Route::post('/products/{id}/engagement', [\App\Http\Controllers\EngagementController::class,'interaction'])->whereNumber('id')->middleware('throttle:60,1,frontend-engagement')->name('interaction');
    Route::get('/products/{product:slug}', [FrontProductController::class, 'show'])->name('products.show')->missing(fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Frontend\ProductSlugRedirectController::class)->redirect($request));

    Route::get('/faqs', [\App\Http\Controllers\Frontend\CmsSupportController::class,'faqs'])->name('faqs');
    Route::post('/contact-enquiries', [\App\Http\Controllers\Frontend\CmsSupportController::class,'contact'])->middleware('throttle:3,1,frontend-contact-enquiry')->name('contact.store');
    Route::get('/pages/{slug}', [\App\Http\Controllers\Frontend\CmsPageController::class,'show'])->where('slug','[a-z0-9-]+')->name('pages.show');
    Route::get('/compare', [\App\Http\Controllers\Frontend\ComparisonController::class,'index'])->name('compare.index');
    Route::post('/compare/{id}', [\App\Http\Controllers\Frontend\ComparisonController::class,'add'])->whereNumber('id')->middleware('throttle:30,1,frontend-compare')->name('compare.add');
    Route::delete('/compare/{id}', [\App\Http\Controllers\Frontend\ComparisonController::class,'remove'])->whereNumber('id')->name('compare.remove');
    Route::delete('/compare', [\App\Http\Controllers\Frontend\ComparisonController::class,'clear'])->name('compare.clear');

    // Cart
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add/{product}', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/{rowId}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{rowId}', [CartController::class, 'remove'])->name('cart.remove');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1,frontend-checkout-store')->name('checkout.store');
    Route::get('/checkout/payment/{attempt}', [\App\Http\Controllers\Frontend\PrepaidCheckoutController::class,'show'])->middleware('throttle:30,1,prepaid-status')->name('prepaid.show');
    Route::post('/checkout/payment/{attempt}/verify', [\App\Http\Controllers\Frontend\PrepaidCheckoutController::class,'verify'])->middleware('throttle:20,1')->name('prepaid.verify');
    Route::post('/orders/{order}/pay', [\App\Http\Controllers\Frontend\RazorpayController::class,'start'])->middleware('throttle:10,1,frontend-payment-start')->name('payment.start');
    Route::post('/orders/{order}/verify-payment', [\App\Http\Controllers\Frontend\RazorpayController::class,'verify'])->middleware('throttle:20,1,frontend-payment-verify')->name('payment.verify');
    Route::get('/guest-orders/{order}/exchange',[\App\Http\Controllers\Frontend\ExchangeController::class,'index'])->name('exchange.index');
    Route::post('/guest-orders/{order}/exchange',[\App\Http\Controllers\Frontend\ExchangeController::class,'store'])->middleware('throttle:5,1,frontend-exchange')->name('exchange.store');
    Route::post('/checkout/email-code',[\App\Http\Controllers\Frontend\GuestCheckoutController::class,'sendCode'])->middleware('throttle:10,1')->name('guest.email-code');
    Route::post('/guest-orders/send-tracking',[\App\Http\Controllers\Frontend\GuestCheckoutController::class,'sendTracking'])->middleware('throttle:5,1')->name('guest.send-tracking');
    Route::get('/guest-orders/{order}/track',[\App\Http\Controllers\Frontend\GuestCheckoutController::class,'track'])->middleware(['signed','throttle:10,1'])->name('guest.track');
    Route::get('/guest-orders',[\App\Http\Controllers\Frontend\GuestCheckoutController::class,'orders'])->name('guest.orders');
    Route::post('/guest-orders/recover',[\App\Http\Controllers\Frontend\GuestCheckoutController::class,'recover'])->middleware('throttle:5,1,frontend-guest-recover')->name('guest.recover');
    Route::post('/guest-orders/{order}/cancel', [\App\Http\Controllers\Frontend\GuestCheckoutController::class,'cancel'])->middleware('throttle:10,1,frontend-guest-cancel')->name('guest.cancel');
    Route::get('/guest-orders/{order}/receipt',[\App\Http\Controllers\OrderReceiptController::class,'download'])->middleware('throttle:15,1')->name('guest.receipt');
    Route::get('/guest-orders/{order}',[\App\Http\Controllers\Frontend\GuestCheckoutController::class,'show'])->name('guest.show');
    // Registered customer account routes
    Route::middleware('auth:web')->group(function () {
        Route::get('/notifications/feed', [\App\Http\Controllers\NotificationCenterController::class,'feed'])->middleware('throttle:60,1,frontend-notifications-feed')->name('notifications.feed');
        Route::post('/notifications/socket-auth', [\App\Http\Controllers\NotificationCenterController::class,'socketAuth'])->middleware('throttle:30,1,frontend-notifications-socket-auth')->name('notifications.socket-auth');
        Route::get('/notification-preferences', [\App\Http\Controllers\NotificationPreferencesController::class,'index'])->middleware('throttle:30,1,frontend-notifications-preferences')->name('notifications.preferences');
        Route::post('/notification-preferences', [\App\Http\Controllers\NotificationPreferencesController::class,'update'])->middleware('throttle:30,1,frontend-notifications-preferences-update')->name('notifications.preferences.update');
        Route::get('/notifications', [\App\Http\Controllers\NotificationCenterController::class,'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationCenterController::class,'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationCenterController::class,'read'])->whereUuid('id')->name('notifications.read');
        Route::post('/account/email-verification', [\App\Http\Controllers\Frontend\EmailVerificationController::class,'send'])->middleware('throttle:3,1,frontend-email-send')->name('email.send');
        Route::get('/account/email-verification/{id}/{hash}', [\App\Http\Controllers\Frontend\EmailVerificationController::class,'verify'])->middleware(['signed','throttle:10,1,frontend-email-verify'])->name('email.verify');
        Route::get('/account', [\App\Http\Controllers\Frontend\AccountController::class,'index'])->name('account');
        Route::patch('/account', [\App\Http\Controllers\Frontend\AccountController::class,'update'])->name('account.update');
        Route::put('/account/password', [\App\Http\Controllers\Frontend\AccountController::class,'password'])->name('account.password');
        Route::get('/account/addresses', [\App\Http\Controllers\Frontend\AccountController::class,'addresses'])->name('addresses');
        Route::post('/account/addresses/import-guest',[\App\Http\Controllers\Frontend\GuestAddressImportController::class,'store'])->middleware('throttle:10,1')->name('addresses.import-guest');
        Route::post('/account/addresses', [\App\Http\Controllers\Frontend\AccountController::class,'saveAddress'])->name('addresses.store');
        Route::put('/account/addresses/{id}', [\App\Http\Controllers\Frontend\AccountController::class,'saveAddress'])->name('addresses.update');
        Route::delete('/account/addresses/{id}', [\App\Http\Controllers\Frontend\AccountController::class,'deleteAddress'])->name('addresses.delete');
        Route::get('/wishlist', [\App\Http\Controllers\Frontend\AccountController::class,'wishlist'])->name('wishlist');
        Route::post('/wishlist/{id}', [\App\Http\Controllers\Frontend\AccountController::class,'addWish'])->name('wishlist.add');
        Route::delete('/wishlist/{id}', [\App\Http\Controllers\Frontend\AccountController::class,'removeWish'])->name('wishlist.remove');
        Route::post('/products/{id}/questions', [\App\Http\Controllers\ProductQuestionController::class,'store'])->whereNumber('id')->middleware('throttle:5,1,customer-product-question')->name('questions.store');
        Route::post('/products/{id}/reviews', [\App\Http\Controllers\Frontend\AccountController::class,'review'])->middleware('throttle:5,1,customer-product-review')->name('reviews.store');
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}/receipt',[\App\Http\Controllers\OrderReceiptController::class,'download'])->middleware('throttle:15,1')->name('orders.receipt');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/cancel', [OrderController::class,'cancel'])->middleware('throttle:10,1,frontend-order-cancel')->name('orders.cancel');
        Route::post('/orders/{order}/reorder', [OrderController::class, 'reorder'])->middleware('throttle:10,1,frontend-orders-reorder')->name('orders.reorder');
    });

    // Customer auth
    Route::middleware('guest:web')->group(function () {
        Route::get('/forgot-password',[FrontAuthController::class,'forgot'])->name('password.request');
        Route::post('/forgot-password',[FrontAuthController::class,'sendReset'])->middleware('throttle:5,1,frontend-password-email')->name('password.email');
        Route::get('/reset-password/{token}',[FrontAuthController::class,'reset'])->name('password.reset');
        Route::post('/reset-password',[FrontAuthController::class,'updateReset'])->middleware('throttle:5,1,frontend-password-update')->name('password.update');
        Route::get('/login', [FrontAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [FrontAuthController::class, 'login'])->middleware('throttle:20,1,frontend-login-submit')->name('login.submit');
        Route::get('/register', [FrontAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [FrontAuthController::class, 'register'])->middleware('throttle:5,1,frontend-register-submit')->name('register.submit');
    });
    Route::post('/logout', [FrontAuthController::class, 'logout'])->name('logout')->middleware('auth:web');
});

Route::post('/webhooks/razorpay',[\App\Http\Controllers\Frontend\RazorpayController::class,'webhook'])->name('webhooks.razorpay');

require __DIR__.'/delivery-management.php';

// Shared moderation media access retains the controller's authorization checks.
Route::get('/review-photos/{rating}/{index}', [\App\Http\Controllers\Frontend\StorefrontReviewController::class, 'photo'])->whereNumber('rating')->whereNumber('index')->middleware('throttle:60,1')->name('frontend.reviews.photo');

if (config('storefront.enabled')) {
    foreach (['storefront-pages.php', 'storefront-newsletter.php', 'storefront-menu.php'] as $file) {
        require_once __DIR__.'/'.$file;
    }
}
