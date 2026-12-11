<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(125);
        \App\Models\Order::observe(\App\Observers\OrderNotificationObserver::class);
        foreach ([\App\Models\Order::class, \App\Models\User::class, \App\Models\Vendor::class, \App\Models\Vendor\Shop::class, \App\Models\Product::class, \App\Models\ProductVariant::class] as $model) {
            $model::observe(\App\Observers\BusinessAlertObserver::class);
        }

        // Website Settings View Composer
        View::composer('*', function ($view) {
            try {
                $settings = WebsiteSetting::current();
            } catch (\Exception $e) {
                $settings = null;
            }
            $view->with('websiteSettings', $settings);
        });

        // Shared header/footer for private storefront pages; homepage and product controllers already supply their own data.
        View::composer('storefront.layouts.app', function ($view) {
            if (isset($view->getData()['configuration'])) return;
            $layouts=app(\App\Services\StorefrontLayouts::class);
            $catalog=$layouts->catalog();
            $view->with([
                'configuration'=>$layouts->current($catalog,app(\App\Services\HomepageSections::class)),
                'sections'=>collect(), 'data'=>[], 'draftPreview'=>false,
                'navigationCategories'=>\App\Models\Category::active()->whereNull('parent_id')->orderBy('name')->limit(20)->get(['id','name']),
            ]);
        });
        // Inject context on the footer view itself, even when an alias or preview includes it.
        View::composer('storefront.footers.*', function ($view) {
            $data = $view->getData();
            if (isset($data['sfFooterSocial'], $data['sfFooterLinks'], $data['sfFooterOnline'], $data['siteName'])) return;
            $settings = $data['websiteSettings'] ?? null;
            $view->with(app(\App\Services\StorefrontFooter::class)->data($settings));
        });
        // SweetAlert directive
        Blade::directive('sweetalert', function () {
            return <<<'blade'
                @if(session('success'))
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            if (window.SwalAlert) {
                                window.SwalAlert.success(@json(session('success')));
                            } else {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success!',
                                    text: @json(session('success')),
                                    timer: 3000,
                                    showConfirmButton: false,
                                    toast: true,
                                    position: 'top-end'
                                });
                            }
                        });
                    </script>
                @endif

                @if(session('error'))
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            if (window.SwalAlert) {
                                window.SwalAlert.error(@json(session('error')));
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: @json(session('error')),
                                    timer: 4000,
                                    showConfirmButton: false,
                                    toast: true,
                                    position: 'top-end'
                                });
                            }
                        });
                    </script>
                @endif

                @if(session('warning'))
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            if (window.SwalAlert) {
                                window.SwalAlert.warning(@json(session('warning')));
                            } else {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Warning!',
                                    text: @json(session('warning')),
                                    timer: 3000,
                                    showConfirmButton: false,
                                    toast: true,
                                    position: 'top-end'
                                });
                            }
                        });
                    </script>
                @endif

                @if(session('info'))
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            if (window.SwalAlert) {
                                window.SwalAlert.info(@json(session('info')));
                            } else {
                                Swal.fire({
                                    icon: 'info',
                                    title: 'Info',
                                    text: @json(session('info')),
                                    timer: 3000,
                                    showConfirmButton: false,
                                    toast: true,
                                    position: 'top-end'
                                });
                            }
                        });
                    </script>
                @endif
            blade;
        });
    }
}
