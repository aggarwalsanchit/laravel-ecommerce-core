<!-- Begin page -->
<div class="wrapper">
    <!-- Sidenav Menu Start -->
    <div class="sidenav-menu">

        <!-- Brand Logo -->
        <a href="{{ route(request()->is('marketplace', 'marketplace/*') ? 'vendor.dashboard' : 'admin.dashboard') }}" class="logo">
            @php
            use App\Models\WebsiteSetting;
            use Illuminate\Support\Facades\Storage;

            $settings = $websiteSettings ?? null;

            // Get logo light (large)
            $logoLightLarge = asset('dummy-admin-logo.webp');
            if ($settings && $settings->logo_light && Storage::disk('public')->exists($settings->logo_light)) {
            $logoLightLarge = asset('storage/' . $settings->logo_light);
            } else {
            $logoLightLarge = asset('dummy-admin-logo.webp');
            }

            // Get logo dark (large)
            $logoDarkLarge = asset('dummy-admin-logo.webp');
            if ($settings && $settings->logo_dark && Storage::disk('public')->exists($settings->logo_dark)) {
            $logoDarkLarge = asset('storage/' . $settings->logo_dark);
            } else {
            $logoDarkLarge = asset('dummy-admin-logo.webp');
            }

            // Get small logo
            $logoSmall = asset('dummy-admin-logo.webp');
            if ($settings && $settings->logo_small && Storage::disk('public')->exists($settings->logo_small)) {
            $logoSmall = asset('storage/' . $settings->logo_small);
            } else {
            $logoSmall = asset('dummy-admin-logo.webp');
            }
            @endphp

            <span class="logo-light">
                <span class="logo-lg"><img src="{{ $logoLightLarge }}"
                        alt="{{ $settings->logo_light_alt_tag ?? 'Logo' }}"></span>
                <span class="logo-sm text-center"><img src="{{ $logoSmall }}"
                        alt="{{ $settings->logo_small_alt_tag ?? 'Logo' }}"></span>
            </span>

            <span class="logo-dark">
                <span class="logo-lg"><img src="{{ $logoDarkLarge }}"
                        alt="{{ $settings->logo_dark_alt_tag ?? 'Logo' }}"></span>
                <span class="logo-sm text-center"><img src="{{ $logoSmall }}"
                        alt="{{ $settings->logo_small_alt_tag ?? 'Logo' }}"></span>
            </span>
        </a>

        <!-- Sidebar Hover Menu Toggle Button -->
        <button class="button-sm-hover">
            <i class="ti ti-circle align-middle"></i>
        </button>

        <!-- Full Sidebar Menu Close Button -->
        <button class="button-close-fullsidebar">
            <i class="ti ti-x align-middle"></i>
        </button>

        <div data-simplebar>

            <!--- Sidenav Menu -->
            <ul class="side-nav">
                @if (request()->is('admin', 'admin/*') && Auth::guard('admin')->check())
                @php $admin = auth()->guard('admin')->user(); @endphp
                @if ($admin->can('view_dashboard'))
                <li class="side-nav-item">
                    <a href="{{ route('admin.dashboard') }}"
                        class="side-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <span class="menu-icon"><i class="ti ti-dashboard"></i></span>
                        <span class="menu-text"> Dashboard </span>
                    </a>
                </li>
                @endif

                <li class="side-nav-title mt-2">Pages</li>
                @if ($admin->hasRole('super_admin', 'admin') && ($admin->can('view_users') || $admin->can('view_permissions') || $admin->can('view_roles')))
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#sidebarAdminUsers" aria-expanded="false"
                        aria-controls="sidebarAdminUsers"
                        class="side-nav-link {{ request()->routeIs('admin.users.index') ? 'active' : '' }}">
                        <span class="menu-icon"><i class="ti ti-user-filled"></i></span>
                        <span class="menu-text"> Users Management</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="sidebarAdminUsers">
                        <ul class="sub-menu">
                            @if ($admin->can('view_users'))
                            <li
                                class="side-nav-item {{ request()->routeIs('admin.users.index') ? 'active' : '' }}">
                                <a href="{{ route('admin.users.index') }}" class="side-nav-link">
                                    <span class="menu-text">Users</span>
                                </a>
                            </li>
                            @endif
                            @if ($admin->can('view_permissions'))
                            <li
                                class="side-nav-item {{ request()->routeIs('admin.permissions.index') ? 'active' : '' }}">
                                <a href="{{ route('admin.permissions.index') }}" class="side-nav-link">
                                    <span class="menu-text">Permissions</span>
                                </a>
                            </li>
                            @endif
                            @if ($admin->can('view_roles'))
                            <li
                                class="side-nav-item {{ request()->routeIs('admin.roles.index') ? 'active' : '' }}">
                                <a href="{{ route('admin.roles.index') }}" class="side-nav-link">
                                    <span class="menu-text">Roles</span>
                                </a>
                            </li>
                            @endif
                        </ul>
                    </div>
                </li>
                @endif
                @if ($admin->can('view_vendors'))
                <li class="side-nav-item">
                    <a href="{{ route('admin.vendors.index') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-users"></i></span>
                        <span class="menu-text"> Vendors </span>
                    </a>
                </li>
                @endif
                @if (
                $admin->can('view_categories') ||
                $admin->can('view_colors') ||
                $admin->can('view_sizes') ||
                $admin->can('view_attributes'))
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#sidebarAdminAttributes" aria-expanded="false"
                        aria-controls="sidebarAdminAttributes"
                        class="side-nav-link {{ request()->routeIs('admin.categories.*','admin.colors.*','admin.sizes.*','admin.brands.*','admin.attributes.*','admin.attribute-groups.*') ? 'active' : '' }}">
                        <span class="menu-icon"><i class="ti ti-user-filled"></i></span>
                        <span class="menu-text"> Attributes</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="sidebarAdminAttributes">
                        <ul class="sub-menu">
                            @if ($admin->can('view_categories'))
                            <li
                                class="side-nav-item {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                                <a href="{{ route('admin.categories.index') }}" class="side-nav-link">
                                    <span class="menu-text">Categories</span>
                                </a>
                            </li>
                            @endif
                            @if ($admin->can('view_colors'))
                            <li
                                class="side-nav-item {{ request()->routeIs('admin.colors.*') ? 'active' : '' }}">
                                <a href="{{ route('admin.colors.index') }}" class="side-nav-link">
                                    <span class="menu-text">Colors</span>
                                </a>
                            </li>
                            @endif
                            @if ($admin->can('view_sizes'))
                            <li
                                class="side-nav-item {{ request()->routeIs('admin.sizes.*') ? 'active' : '' }}">
                                <a href="{{ route('admin.sizes.index') }}" class="side-nav-link">
                                    <span class="menu-text">Sizes</span>
                                </a>
                            </li>
                            @endif
                            @if ($admin->can('view_brands'))
                            <li
                                class="side-nav-item {{ request()->routeIs('admin.brands.*') ? 'active' : '' }}">
                                <a href="{{ route('admin.brands.index') }}" class="side-nav-link">
                                    <span class="menu-text">Brands</span>
                                </a>
                            </li>
                            @endif
                            @if ($admin->can('view_attributes'))
                            <li
                                class="side-nav-item {{ request()->routeIs('admin.attributes.*') ? 'active' : '' }}">
                                <a href="{{ route('admin.attributes.index') }}" class="side-nav-link">
                                    <span class="menu-text">Custom Attributes</span>
                                </a>
                            </li>
                            @endif
                            @if ($admin->can('view_attributes'))
                            <li class="side-nav-item">
                                <a href="{{ route('admin.attribute-groups.index') }}"
                                    class="side-nav-link">
                                    <span class="menu-text">Attributes Groups</span>
                                </a>
                            </li>
                            @endif
                        </ul>
                    </div>
                </li>
                @endif


                @if ($admin->can('view_discounts'))
                <li class="side-nav-item">
                    <a href="{{ route('admin.discounts.index') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-folder-filled"></i></span>
                        <span class="menu-text"> Discounts </span>
                    </a>
                </li>
                @endif
                @if ($admin->can('view_all_products'))
                <li class="side-nav-item">
                    <a href="{{ route('admin.products.index') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-folder-filled"></i></span>
                        <span class="menu-text"> Products </span>
                    </a>
                </li>
                @endif
                @if ($admin->can('view_all_products'))
                <li class="side-nav-item"><a class="side-nav-link" href="{{ route('admin.inventory.index') }}"><span class="menu-icon"><i class="ti ti-box"></i></span><span class="menu-text">Inventory</span></a></li>
                @endif
                @if ($admin->hasRole('super_admin'))
                <li class="side-nav-item"><a href="{{ route('admin.customers.index') }}" class="side-nav-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}"><span class="menu-icon"><i class="ti ti-users"></i></span><span class="menu-text">Customers</span></a></li>
                @endif
                @if ($admin->can('view_all_orders'))
                <li class="side-nav-item"><a href="{{ route('admin.orders.index') }}" class="side-nav-link {{ request()->routeIs('admin.orders*') ? 'active' : '' }}"><span class="menu-icon"><i class="ti ti-shopping-cart"></i></span><span class="menu-text">Orders</span></a></li>
                <li class="side-nav-item"><a class="side-nav-link {{ request()->routeIs('admin.exchanges.index') ? 'active' : '' }}" href="{{ route('admin.exchanges.index') }}"><span class="menu-icon"><i class="ti ti-repeat"></i></span><span class="menu-text">Exchanges</span></a></li>
                @endif

                @if ($admin->hasRole('super_admin') || $admin->can('view_payments'))
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#sidebarAdminPayments" aria-expanded="{{ request()->routeIs('admin.payments.*','admin.refunds.*','admin.finance.*','admin.payment-settings.*') ? 'true' : 'false' }}" aria-controls="sidebarAdminPayments" class="side-nav-link {{ request()->routeIs('admin.payments.*','admin.refunds.*','admin.finance.*','admin.payment-settings.*') ? 'active' : '' }}"><span class="menu-icon"><i class="ti ti-credit-card"></i></span><span class="menu-text">Payments</span><span class="menu-arrow"></span></a>
                    <div class="collapse {{ request()->routeIs('admin.payments.*','admin.refunds.*','admin.finance.*','admin.payment-settings.*') ? 'show' : '' }}" id="sidebarAdminPayments">
                        <ul class="sub-menu">
                            @if (\Illuminate\Support\Facades\Route::has('admin.payments.index') && $admin->can('view_payments'))
                            <li class="side-nav-item {{ request()->routeIs('admin.payments.index') ? 'active' : '' }}"><a href="{{ route('admin.payments.index') }}" class="side-nav-link"><span class="menu-text">Transactions</span></a></li>
                            @endif
                            @if ($admin->hasRole('super_admin'))
                            <li class="side-nav-item"><a href="{{ route('admin.finance.index') }}" class="side-nav-link"><span class="menu-icon"><i class="ti ti-wallet"></i></span><span class="menu-text">Seller Settlements</span></a></li>
                            <li class="side-nav-item"><a href="{{ route('admin.finance.attempts') }}" class="side-nav-link"><span class="menu-icon"><i class="ti ti-history"></i></span><span class="menu-text">Checkout Attempts</span></a></li>
                            @endif
                            @if (\Illuminate\Support\Facades\Route::has('admin.payment-settings.index') && $admin->hasRole('super_admin'))
                            <li class="side-nav-item {{ request()->routeIs('admin.payment-settings.index') ? 'active' : '' }}"><a href="{{ route('admin.payment-settings.index') }}" class="side-nav-link"><span class="menu-text">Payment Settings</span></a></li>
                            @endif
                        </ul>
                    </div>
                </li>
                @endif
                @if ($admin->can('view_reports'))<li class="side-nav-item"><a class="side-nav-link" href="{{ route('admin.engagement') }}"><span class="menu-icon"><i class="ti ti-chart-arcs"></i></span><span class="menu-text">Analytics</span></a></li>@endif
                @if ($admin->hasRole('super_admin'))
                <li class="side-nav-item"><a class="side-nav-link" href="{{ route('admin.billing.index') }}"><span class="menu-icon"><i class="ti ti-file-invoice"></i></span><span class="menu-text">Subscription Plans</span></a></li>
                @endif
                @if ($admin->can('view_all_products'))
                <li class="side-nav-item"><a class="side-nav-link {{ request()->routeIs('admin.product-questions.*') ? 'active' : '' }}" href="{{ route('admin.product-questions.index') }}"><span class="menu-icon"><i class="ti ti-message-question"></i></span><span class="menu-text">Product Questions</span></a></li>
                <li class="side-nav-item"><a class="side-nav-link {{ request()->routeIs('admin.exchanges.products') ? 'active' : '' }}" href="{{ route('admin.exchanges.products') }}"><span class="menu-icon"><i class="ti ti-checklist"></i></span><span class="menu-text">Exchange Eligibility</span></a></li>
                @endif



                @if (config('storefront.enabled') && ($admin->can('view_all_products') || $admin->hasRole('super_admin')))
                <li class="side-nav-item"><a data-bs-toggle="collapse" href="#sidebarStorefrontBuilder" aria-expanded="{{ request()->routeIs('admin.cms-pages.*','admin.storefront-menu.*','admin.storefront-subscribers.*','admin.storefront-outreach.*','admin.storefront-layout.*','admin.storefront-products.*','admin.storefront-pages.*','admin.storefront-tags.*','admin.storefront-copy.*')?'true':'false' }}" class="side-nav-link"><span class="menu-icon"><i class="ti ti-layout-grid"></i></span><span class="menu-text">Storefront Builder</span><span class="menu-arrow"></span></a>
                    <div id="sidebarStorefrontBuilder" class="collapse {{ request()->routeIs('admin.cms-pages.*','admin.storefront-menu.*','admin.storefront-subscribers.*','admin.storefront-outreach.*','admin.storefront-layout.*','admin.storefront-products.*','admin.storefront-pages.*','admin.storefront-tags.*','admin.storefront-copy.*')?'show':'' }}"><ul class="sub-menu">
@if($admin->hasRole('super_admin') && Route::has('admin.cms-pages.index'))
<li class="side-nav-item {{ request()->routeIs('admin.cms-pages.*') ? 'active' : '' }}"><a class="side-nav-link" href="{{ route('admin.cms-pages.index') }}"><span class="menu-icon"><i class="ti ti-file-text"></i></span><span class="menu-text">Storefront CMS Pages</span></a></li>
@endif
                        @if($admin->hasRole('super_admin') && Route::has('admin.storefront-outreach.index'))<li class="side-nav-item {{ request()->routeIs('admin.storefront-outreach.*')?'active':'' }}"><a class="side-nav-link" href="{{ route('admin.storefront-outreach.index') }}"><span class="menu-icon"><i class="ti ti-mail"></i></span><span class="menu-text">Campaigns &amp; Delivery</span></a></li>@endif
                        @if($admin->hasRole('super_admin') && Route::has('admin.storefront-subscribers.index'))<li class="side-nav-item {{ request()->routeIs('admin.storefront-subscribers.*')?'active':'' }}"><a class="side-nav-link" href="{{ route('admin.storefront-subscribers.index') }}"><span class="menu-icon"><i class="ti ti-mail"></i></span><span class="menu-text">Newsletter Subscribers</span></a></li>@endif
                        @if($admin->hasRole('super_admin') && Route::has('admin.storefront-menu.index'))<li class="side-nav-item {{ request()->routeIs('admin.storefront-menu.*')?'active':'' }}"><a class="side-nav-link" href="{{ route('admin.storefront-menu.index') }}"><span class="menu-icon"><i class="ti ti-menu-2"></i></span><span class="menu-text">Storefront Menu</span></a></li>@endif
                        @if($admin->hasRole('super_admin'))<li class="side-nav-item {{ request()->routeIs('admin.storefront-layout.*')?'active':'' }}"><a class="side-nav-link" href="{{ route('admin.storefront-layout.index') }}"><span class="menu-icon"><i class="ti ti-home"></i></span><span class="menu-text">Homepage</span></a></li>@endif
                        @if($admin->can('view_all_products'))<li class="side-nav-item {{ request()->routeIs('admin.storefront-products.*')?'active':'' }}"><a class="side-nav-link" href="{{ route('admin.storefront-products.index') }}"><span class="menu-icon"><i class="ti ti-package"></i></span><span class="menu-text">Product Details</span></a></li>@endif
                        @if($admin->can('view_all_products'))<li class="side-nav-item {{ request()->routeIs('admin.storefront-tags.*')?'active':'' }}"><a class="side-nav-link" href="{{ route('admin.storefront-tags.index') }}"><span class="menu-icon"><i class="ti ti-tags"></i></span><span class="menu-text">Product Tags</span></a></li>@endif
                        @if($admin->hasRole('super_admin'))
                        <li class="side-nav-item {{ request()->routeIs('admin.storefront-copy.*')?'active':'' }}"><a class="side-nav-link" href="{{ route('admin.storefront-copy.index','about') }}"><span class="menu-icon"><i class="ti ti-file-text"></i></span><span class="menu-text">Page Content</span></a></li>
                        @endif
                        @if($admin->hasRole('super_admin'))@foreach(['catalog'=>['Product Listing','ti-list'],'checkout'=>['Cart & Checkout','ti-shopping-cart'],'account'=>['Customer Account','ti-user'],'auth'=>['Authentication','ti-lock'],'support'=>['CMS & Support','ti-file-text']] as $group=>[$label,$icon])<li class="side-nav-item {{ request()->routeIs('admin.storefront-pages.*') && request()->route('group')===$group?'active':'' }}"><a class="side-nav-link" href="{{ route('admin.storefront-pages.index',$group) }}"><span class="menu-icon"><i class="ti {{ $icon }}"></i></span><span class="menu-text">{{ $label }}</span></a></li>@endforeach @endif
                    </ul></div></li>
                @endif
                @if (!config('storefront.enabled') && $admin->hasRole('super_admin'))
                <li class="side-nav-item"><a class="side-nav-link" href="{{ route('admin.storefront-outreach.index') }}"><span class="menu-icon"><i class="ti ti-truck"></i></span><span class="menu-text">Delivery Rules</span></a></li>
                @endif
                @if ($admin->hasRole('super_admin') && \Illuminate\Support\Facades\Route::has('admin.cms-pages.index'))
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#sidebarAdminStaticPages" aria-expanded="{{ request()->routeIs('admin.homepage-sections.*','admin.homepage-features.*','admin.homepage-banners.*','admin.cms-pages.*','admin.cms-faq.*','admin.cms-enquiries.*') ? 'true' : 'false' }}" aria-controls="sidebarAdminStaticPages" class="side-nav-link {{ request()->routeIs('admin.homepage-sections.*','admin.homepage-features.*','admin.homepage-banners.*','admin.cms-pages.*','admin.cms-faq.*','admin.cms-enquiries.*') ? 'active' : '' }}"><span class="menu-icon"><i class="ti ti-layout-grid"></i></span><span class="menu-text">Static Pages</span><span class="menu-arrow"></span></a>
                    <div class="collapse {{ request()->routeIs('admin.homepage-sections.*','admin.homepage-features.*','admin.homepage-banners.*','admin.cms-pages.*','admin.cms-faq.*','admin.cms-enquiries.*') ? 'show' : '' }}" id="sidebarAdminStaticPages">
                        <ul class="sub-menu">
                            <li class="side-nav-item {{ request()->routeIs('admin.homepage-sections.*') ? 'active' : '' }}"><a class="side-nav-link" href="{{ route('admin.homepage-sections.index') }}"><span class="menu-icon"></span><span class="menu-text">Homepage Sections</span></a></li>
                            <li class="side-nav-item {{ request()->routeIs('admin.homepage-features.*') ? 'active' : '' }}"><a class="side-nav-link" href="{{ route('admin.homepage-features.index','products') }}"><span class="menu-icon"></span><span class="menu-text">Homepage Items</span></a></li>
                            <li class="side-nav-item {{ request()->routeIs('admin.homepage-banners.*') ? 'active' : '' }}"><a class="side-nav-link" href="{{ route('admin.homepage-banners.index') }}"><span class="menu-icon"></span><span class="menu-text">Homepage Banners</span></a></li>
                            <li class="side-nav-item {{ request()->routeIs('admin.cms-pages.*') ? 'active' : '' }}"><a class="side-nav-link" href="{{ route('admin.cms-pages.index') }}"><span class="menu-icon"></span><span class="menu-text">CMS Pages</span></a></li>
                            <li class="side-nav-item"><a class="side-nav-link" href="{{ route('admin.cms-faq.index','categories') }}"><span class="menu-icon"></span><span class="menu-text">FAQs</span></a></li>
                            <li class="side-nav-item"><a class="side-nav-link" href="{{ route('admin.cms-enquiries.index') }}"><span class="menu-icon"></span><span class="menu-text">Contact Enquiries</span></a></li>
                        </ul>
                    </div>
                </li>
                @endif

                @if ($admin->hasRole('super_admin') && \Illuminate\Support\Facades\Route::has('admin.website-settings.index'))
                <li class="side-nav-item"><a class="side-nav-link" href="{{ route('admin.website-settings.index') }}"><span class="menu-icon"><i class="ti ti-settings"></i></span><span class="menu-text">Website Settings</span></a></li>
                @endif
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#sidebarAdminNotifications" aria-expanded="{{ request()->routeIs('admin.notifications.*') ? 'true' : 'false' }}" aria-controls="sidebarAdminNotifications" class="side-nav-link {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}"><span class="menu-icon"><i class="ti ti-bell"></i></span><span class="menu-text">Notifications</span><span class="menu-arrow"></span></a>
                    <div class="collapse {{ request()->routeIs('admin.notifications.*') ? 'show' : '' }}" id="sidebarAdminNotifications">
                        <ul class="sub-menu">
                            @if (\Illuminate\Support\Facades\Route::has('admin.notifications.index'))
                            <li class="side-nav-item {{ request()->routeIs('admin.notifications.index') ? 'active' : '' }}"><a href="{{ route('admin.notifications.index') }}" class="side-nav-link"><span class="menu-text">Notification Inbox</span></a></li>
                            @endif
                            @if (\Illuminate\Support\Facades\Route::has('admin.notifications.preferences'))
                            <li class="side-nav-item {{ request()->routeIs('admin.notifications.preferences') ? 'active' : '' }}"><a href="{{ route('admin.notifications.preferences') }}" class="side-nav-link"><span class="menu-text">Preferences</span></a></li>
                            @endif
                            @if (\Illuminate\Support\Facades\Route::has('admin.notifications.global') && $admin->hasRole('super_admin'))
                            <li class="side-nav-item {{ request()->routeIs('admin.notifications.global') ? 'active' : '' }}"><a href="{{ route('admin.notifications.global') }}" class="side-nav-link"><span class="menu-text">Global Settings</span></a></li>
                            @endif
                            @if (\Illuminate\Support\Facades\Route::has('admin.notifications.templates') && $admin->hasRole('super_admin'))
                            <li class="side-nav-item {{ request()->routeIs('admin.notifications.templates') ? 'active' : '' }}"><a href="{{ route('admin.notifications.templates') }}" class="side-nav-link"><span class="menu-text">Email Templates</span></a></li>
                            @endif
                            @if (\Illuminate\Support\Facades\Route::has('admin.notifications.deliveries') && $admin->hasRole('super_admin'))
                            <li class="side-nav-item {{ request()->routeIs('admin.notifications.deliveries') ? 'active' : '' }}"><a href="{{ route('admin.notifications.deliveries') }}" class="side-nav-link"><span class="menu-text">Email Delivery History</span></a></li>
                            @endif
                        </ul>
                    </div>
                </li>
                @if ($admin->can('view_logs'))
                <li class="side-nav-item"><a href="{{ route('admin.activity-logs.index') }}" class="side-nav-link"><span class="menu-icon"><i class="ti ti-history"></i></span><span class="menu-text">Activity Logs</span></a></li>
                <li class="side-nav-item"><a href="{{ route('admin.request-audit') }}" class="side-nav-link"><span class="menu-icon"><i class="ti ti-shield"></i></span><span class="menu-text">Request Audit</span></a></li>
                @endif
                @if ($admin->hasRole('super_admin'))
                <li class="side-nav-item"><a class="side-nav-link" href="{{ route('admin.database-backups.index') }}"><span class="menu-icon"><i class="ti ti-database-export"></i></span><span class="menu-text">Database Backups</span></a></li>
                @endif
                @elseif(request()->is('marketplace', 'marketplace/*') && Auth::guard('vendor')->check())
                @php
                $vendor = Auth::guard('vendor')->user();
                $shop = $vendor->shop;

                $isVerified = $shop &&
                $shop->account_status === 'verified';
                @endphp
                @if ($vendor->can('view_dashboard'))
                <li class="side-nav-item">
                    <a href="{{ route('vendor.dashboard') }}"
                        class="side-nav-link {{ request()->routeIs('vendor.dashboard') ? 'active' : '' }}">

                        <span class="menu-icon">
                            <i class="ti ti-dashboard"></i>
                        </span>

                        <span class="menu-text">
                            Dashboard
                        </span>
                    </a>
                </li>
                @endif
                <li class="side-nav-title mt-2">Pages</li>
                {{-- Complete Profile Menu (Show for pending vendors OR if profile not complete) --}}
                @if (
                $shop &&
                in_array($shop->account_status, ['pending', 'rejected']) &&
                $vendor->is_owner &&
                $vendor->can('complete_profile')
                )
                <li class="side-nav-item">
                    <a href="{{ route('vendor.complete-profile') }}"
                        class="side-nav-link {{ request()->routeIs('vendor.complete-profile') ? 'active' : '' }}">

                        <span class="menu-icon">
                            <i class="ti ti-user-check"></i>
                        </span>

                        <span class="menu-text">
                            Complete Profile
                        </span>
                    </a>
                </li>
                @endif

                @if ($isVerified && $vendor->can('manage_store_settings') && \Illuminate\Support\Facades\Route::has('vendor.settings.edit'))
                <li class="side-nav-item"><a href="{{ route('vendor.settings.edit') }}" class="side-nav-link {{ request()->routeIs('vendor.settings.*') ? 'active' : '' }}"><span class="menu-icon"><i class="ti ti-settings"></i></span><span class="menu-text">Shop Settings</span></a></li>
                @endif
                @if ($isVerified && $vendor->can('view_discounts'))
                <li class="side-nav-item"><a class="side-nav-link {{ request()->routeIs('vendor.shop-coupons.*') ? 'active' : '' }}" href="{{ route('vendor.shop-coupons.index') }}"><span class="menu-icon"><i class="ti ti-discount-2"></i></span><span class="menu-text">Discounts</span></a></li>
                @endif
                @if ($isVerified)
                @if ($vendor->can('view_staff'))
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#sidebarVendorStaff" aria-expanded="false"
                        aria-controls="sidebarVendorStaff" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-user-filled"></i></span>
                        <span class="menu-text"> Staff </span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="sidebarVendorStaff">
                        <ul class="sub-menu">
                            <li class="side-nav-item">
                                <a href="{{ route('vendor.staff.index') }}" class="side-nav-link">
                                    <span class="menu-text">Staff</span>
                                </a>
                            </li>
                            <li class="side-nav-item">
                                <a href="{{ route('vendor.permissions.index') }}" class="side-nav-link">
                                    <span class="menu-text">Permissions</span>
                                </a>
                            </li>
                            <li class="side-nav-item">
                                <a href="{{ route('vendor.roles.index') }}" class="side-nav-link">
                                    <span class="menu-text">Roles</span>
                                </a>
                            </li>

                        </ul>
                    </div>
                </li>
                @endif
                @if (
                $vendor->can('view_categories') ||
                $vendor->can('view_colors') ||
                $vendor->can('view_sizes') ||
                $vendor->can('view_brands') ||
                $vendor->can('view_attributes'))
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#sidebarVendorAttributes" aria-expanded="false"
                        aria-controls="sidebarVendorAttributes"
                        class="side-nav-link {{ request()->routeIs('vendor.users.index') ? 'active' : '' }}">
                        <span class="menu-icon"><i class="ti ti-user-filled"></i></span>
                        <span class="menu-text"> Attributes</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="sidebarVendorAttributes">
                        <ul class="sub-menu">
                            @if ($vendor->can('view_categories'))
                            <li
                                class="side-nav-item {{ request()->routeIs('vendor.categories.*') ? 'active' : '' }}">
                                <a href="{{ route('vendor.categories.index') }}" class="side-nav-link">
                                    <span class="menu-text">Categories</span>
                                </a>
                            </li>
                            @endif
                            @if ($vendor->can('view_colors'))
                            <li
                                class="side-nav-item {{ request()->routeIs('vendor.colors.*') ? 'active' : '' }}">
                                <a href="{{ route('vendor.colors.index') }}" class="side-nav-link">
                                    <span class="menu-text">Colors</span>
                                </a>
                            </li>
                            @endif
                            @if ($vendor->can('view_sizes'))
                            <li
                                class="side-nav-item {{ request()->routeIs('vendor.sizes.*') ? 'active' : '' }}">
                                <a href="{{ route('vendor.sizes.index') }}" class="side-nav-link">
                                    <span class="menu-text">Sizes</span>
                                </a>
                            </li>
                            @endif
                            @if ($vendor->can('view_brands'))
                            <li
                                class="side-nav-item {{ request()->routeIs('vendor.brands.*') ? 'active' : '' }}">
                                <a href="{{ route('vendor.brands.index') }}" class="side-nav-link">
                                    <span class="menu-text">Brands</span>
                                </a>
                            </li>
                            @endif
                            @if ($vendor->can('view_attributes'))
                            <li
                                class="side-nav-item {{ request()->routeIs('vendor.attributes.*') ? 'active' : '' }}">
                                <a href="{{ route('vendor.attributes.index') }}" class="side-nav-link">
                                    <span class="menu-text">Custom Attributes</span>
                                </a>
                            </li>
                            @endif

                        </ul>
                    </div>
                </li>
                @endif
                @if ($vendor->can('view_products'))
                <li class="side-nav-item">
                    <a href="{{ route('vendor.products.index') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-folder-filled"></i></span>
                        <span class="menu-text"> Products </span>
                    </a>
                </li>
                @endif
                @if ($isVerified && $vendor->can('edit_products'))
                <li class="side-nav-item"><a class="side-nav-link {{ request()->routeIs('vendor.wholesale-contacts.*')?'active':'' }}" href="{{ route('vendor.wholesale-contacts.index') }}"><span class="menu-icon"><i class="ti ti-phone"></i></span><span class="menu-text">Wholesale Contacts</span></a></li>
                @endif
                @if ($isVerified && $vendor->can('view_orders'))

                <li class="side-nav-item"><a href="{{ route('vendor.customers.index') }}" class="side-nav-link {{ request()->routeIs('vendor.customers.*') ? 'active' : '' }}"><span class="menu-icon"><i class="ti ti-users"></i></span><span class="menu-text">Customers</span></a></li>
                <li class="side-nav-item"><a href="{{ route('vendor.orders') }}" class="side-nav-link {{ request()->routeIs('vendor.orders*') ? 'active' : '' }}"><span class="menu-icon"><i class="ti ti-shopping-cart"></i></span><span class="menu-text">Orders</span></a></li>
                <li class="side-nav-item"><a href="{{ route('vendor.payments.index') }}" class="side-nav-link {{ request()->routeIs('vendor.payments.*')?'active':'' }}"><span class="menu-icon"><i class="ti ti-credit-card"></i></span><span class="menu-text">Payment Transactions</span></a></li>
                <li class="side-nav-item"><a class="side-nav-link {{ request()->routeIs('vendor.exchanges.index') ? 'active' : '' }}" href="{{ route('vendor.exchanges.index') }}"><span class="menu-icon"><i class="ti ti-repeat"></i></span><span class="menu-text">Exchanges</span></a></li>
                @endif
                @if ($isVerified && $vendor->can('view_analytics'))<li class="side-nav-item"><a class="side-nav-link" href="{{ route('vendor.analytics') }}"><span class="menu-icon"><i class="ti ti-chart-arcs"></i></span><span class="menu-text">Analytics</span></a></li>@endif
                @if ($isVerified && $vendor->can('view_products'))
                <li class="side-nav-item"><a class="side-nav-link {{ request()->routeIs('vendor.product-questions.*') ? 'active' : '' }}" href="{{ route('vendor.product-questions.index') }}"><span class="menu-icon"><i class="ti ti-message-question"></i></span><span class="menu-text">Product Questions</span></a></li>
                <li class="side-nav-item"><a class="side-nav-link {{ request()->routeIs('vendor.exchanges.products') ? 'active' : '' }}" href="{{ route('vendor.exchanges.products') }}"><span class="menu-icon"><i class="ti ti-checklist"></i></span><span class="menu-text">Exchange Eligibility</span></a></li>
                @if(config('storefront.enabled') && $vendor->can('view_products'))<li class="side-nav-item"><a class="side-nav-link {{ request()->routeIs('vendor.storefront-products.*')?'active':'' }}" href="{{ route('vendor.storefront-products.index') }}"><span class="menu-icon"><i class="ti ti-layout-grid"></i></span><span class="menu-text">Product Designs</span></a></li>@endif
                @if(config('storefront.enabled') && $vendor->can('view_products'))<li class="side-nav-item"><a class="side-nav-link {{ request()->routeIs('vendor.storefront-tags.*')?'active':'' }}" href="{{ route('vendor.storefront-tags.index') }}"><span class="menu-icon"><i class="ti ti-tags"></i></span><span class="menu-text">Product Tags</span></a></li>@endif
                @endif
                @if ($isVerified && $vendor->can('view_products'))
                <li class="side-nav-item"><a class="side-nav-link" href="{{ route('vendor.inventory.index') }}"><span class="menu-icon"><i class="ti ti-box"></i></span><span class="menu-text">Inventory</span></a></li>
                @endif
                @if ($isVerified && $vendor->is_owner && $vendor->hasRole('store_owner') && $shop->isThirdParty())
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#sidebarVendorNotifications" aria-expanded="{{ request()->routeIs('vendor.notifications.*') ? 'true' : 'false' }}" aria-controls="sidebarVendorNotifications" class="side-nav-link {{ request()->routeIs('vendor.notifications.*') ? 'active' : '' }}"><span class="menu-icon"><i class="ti ti-bell"></i></span><span class="menu-text">Notifications</span><span class="menu-arrow"></span></a>
                    <div class="collapse {{ request()->routeIs('vendor.notifications.*') ? 'show' : '' }}" id="sidebarVendorNotifications">
                        <ul class="sub-menu">
                            @if (\Illuminate\Support\Facades\Route::has('vendor.notifications.index'))
                            <li class="side-nav-item {{ request()->routeIs('vendor.notifications.index') ? 'active' : '' }}"><a href="{{ route('vendor.notifications.index') }}" class="side-nav-link"><span class="menu-text">Notification Inbox</span></a></li>
                            @endif
                            @if (\Illuminate\Support\Facades\Route::has('vendor.notifications.preferences'))
                            <li class="side-nav-item {{ request()->routeIs('vendor.notifications.preferences') ? 'active' : '' }}"><a href="{{ route('vendor.notifications.preferences') }}" class="side-nav-link"><span class="menu-text">Preferences</span></a></li>
                            @endif
                        </ul>
                    </div>
                </li>
                @if ($isVerified && $vendor->can('view_withdrawals') && $vendor->shop?->isThirdParty())
                <li class="side-nav-item"><a href="{{ route('vendor.finance.index') }}" class="side-nav-link {{ request()->routeIs('vendor.finance.*') ? 'active' : '' }}"><span class="menu-icon"><i class="ti ti-wallet"></i></span><span class="menu-text">Earnings &amp; Settlements</span></a></li>
                @endif
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#sidebarVendorPayments" aria-expanded="{{ request()->routeIs('vendor.gateway.*','vendor.billing.*','vendor.finance.*') ? 'true' : 'false' }}" aria-controls="sidebarVendorPayments" class="side-nav-link {{ request()->routeIs('vendor.gateway.*','vendor.billing.*','vendor.finance.*') ? 'active' : '' }}"><span class="menu-icon"><i class="ti ti-credit-card"></i></span><span class="menu-text">Payments</span><span class="menu-arrow"></span></a>
                    <div class="collapse {{ request()->routeIs('vendor.gateway.*','vendor.billing.*','vendor.finance.*') ? 'show' : '' }}" id="sidebarVendorPayments">
                        <ul class="sub-menu">
                            @if ($vendor->is_owner && $vendor->hasRole('store_owner') && $vendor->shop?->isThirdParty() && \Illuminate\Support\Facades\Route::has('vendor.gateway.index'))
                            <li class="side-nav-item {{ request()->routeIs('vendor.gateway.index') ? 'active' : '' }}"><a href="{{ route('vendor.gateway.index') }}" class="side-nav-link"><span class="menu-text">Payment Methods</span></a></li>
                            @endif
                            @if ($vendor->is_owner && $vendor->hasRole('store_owner') && $vendor->shop?->isThirdParty() && \Illuminate\Support\Facades\Route::has('vendor.billing.index'))
                            <li class="side-nav-item {{ request()->routeIs('vendor.billing.index') ? 'active' : '' }}"><a href="{{ route('vendor.billing.index') }}" class="side-nav-link"><span class="menu-icon"><i class="ti ti-file-invoice"></i></span><span class="menu-text">Billing &amp; Subscription</span></a></li>
                            @endif
                        </ul>
                    </div>
                </li>
                @endif

                @if ($isVerified && $vendor->can('view_logs'))
                <li class="side-nav-item"><a href="{{ route('vendor.activity-logs.index') }}" class="side-nav-link"><span class="menu-icon"><i class="ti ti-history"></i></span><span class="menu-text">Activity Logs</span></a></li>
                <li class="side-nav-item"><a href="{{ route('vendor.request-audit') }}" class="side-nav-link"><span class="menu-icon"><i class="ti ti-shield"></i></span><span class="menu-text">Request Audit</span></a></li>
                @endif

                
        @endif
        @endif
        {{-- Boron sample-only HTML links are intentionally not rendered in application menus. --}}
        </ul>

        <div class="clearfix"></div>
    </div>
</div>
<!-- Sidenav Menu End -->