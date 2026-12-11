<!-- Topbar Start -->
<header class="app-topbar">
    <div class="page-container topbar-menu">
        <div class="d-flex align-items-center gap-2">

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

                    // Get small logo (sidebar)
                    $logoSmall = asset('dummy-admin-logo.webp');
                    if (
                        $settings &&
                        $settings->logo_small &&
                        Storage::disk('public')->exists($settings->logo_small)
                    ) {
                        $logoSmall = asset('storage/' . $settings->logo_small);
                    } else {
                        $logoSmall = asset('dummy-admin-logo.webp');
                    }
                @endphp

                <span class="logo-light">
                    <span class="logo-lg"><img src="{{ $logoLightLarge }}"
                            alt="{{ $settings->logo_light_alt_tag ?? 'Logo' }}"></span>
                    <span class="logo-sm"><img src="{{ $logoSmall }}"
                            alt="{{ $settings->logo_small_alt_tag ?? 'Logo' }}"></span>
                </span>

                <span class="logo-dark">
                    <span class="logo-lg"><img src="{{ $logoDarkLarge }}"
                            alt="{{ $settings->logo_dark_alt_tag ?? 'Logo' }}"></span>
                    <span class="logo-sm"><img src="{{ $logoSmall }}"
                            alt="{{ $settings->logo_small_alt_tag ?? 'Logo' }}"></span>
                </span>
            </a>

            <!-- Sidebar Menu Toggle Button -->
            <button type="button" aria-label="Toggle sidebar" class="sidenav-toggle-button btn btn-secondary btn-icon">
                <i class="ti ti-menu-deep fs-24"></i>
            </button>

            <!-- Horizontal Menu Toggle Button -->
            <button type="button" aria-label="Toggle navigation" class="topnav-toggle-button" data-bs-toggle="collapse" data-bs-target="#topnav-menu-content">
                <i class="ti ti-menu-deep fs-22"></i>
            </button>

            <!-- Button Trigger Search Modal -->
            <button class="topbar-search text-muted d-none d-xl-flex gap-2 align-items-center" data-bs-toggle="modal"
                data-bs-target="#searchModal" type="button" aria-label="Search navigation pages">
                <i class="ti ti-search fs-18" aria-hidden="true"></i>
                <span class="me-2">Find a page</span>
                <span class="ms-auto badge bg-primary-subtle text-primary">Ctrl / ⌘ K</span>
            </button>

            <!-- Mega Menu Dropdown -->
            {{-- <div class="topbar-item d-none d-md-flex">
                <div class="dropdown">
                    <a href="" class="topbar-link btn btn-link px-2 dropdown-toggle drop-arrow-none fw-medium" data-bs-toggle="dropdown" data-bs-trigger="hover" data-bs-offset="0,24" aria-haspopup="false" aria-expanded="false">
                        Pages <i class="ti ti-chevron-down ms-1"></i>
                    </a>

                    <div class="dropdown-menu dropdown-menu-xxl p-0">
                        <div class="row g-0">
                            <div class="col-md-4">
                                <div class="p-3">
                                    <h5 class="mb-2 fw-semibold">UI Components</h5>
                                    <ul class="list-unstyled megamenu-list">
                                        <li>
                                            <a href="#!">Widgets</a>
                                        </li>
                                        <li>
                                            <a href="extended-dragula.html">Dragula</a>
                                        </li>
                                        <li>
                                            <a href="ui-dropdowns.html">Dropdowns</a>
                                        </li>
                                        <li>
                                            <a href="extended-ratings.html">Ratings</a>
                                        </li>
                                        <li>
                                            <a href="extended-sweetalerts.html">Sweet Alerts</a>
                                        </li>
                                        <li>
                                            <a href="extended-scrollbar.html">Scrollbar</a>
                                        </li>
                                        <li>
                                            <a href="form-range-slider.html">Range Slider</a>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="p-3">
                                    <h5 class="mb-2 fw-semibold">Applications</h5>
                                    <ul class="list-unstyled megamenu-list">
                                        <li>
                                            <a href="apps-ecommerce-products.html">eCommerce Pages</a>
                                        </li>
                                        <li>
                                            <a href="#!">Hospital</a>
                                        </li>
                                        <li>
                                            <a href="apps-email.html">Email</a>
                                        </li>
                                        <li>
                                            <a href="apps-calendar.html">Calendar</a>
                                        </li>
                                        <li>
                                            <a href="#!">Kanban Board</a>
                                        </li>
                                        <li>
                                            <a href="apps-invoices.html">Invoice Management</a>
                                        </li>
                                        <li>
                                            <a href="pages-pricing.html">Pricing</a>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <div class="col-md-4 bg-light bg-opacity-50">
                                <div class="p-3">
                                    <h5 class="mb-2 fw-semibold">Extra Pages</h5>
                                    <ul class="list-unstyled megamenu-list">
                                        <li>
                                            <a href="javascript:void(0);">Left Sidebar with User</a>
                                        </li>
                                        <li>
                                            <a href="javascript:void(0);">Menu Collapsed</a>
                                        </li>
                                        <li>
                                            <a href="javascript:void(0);">Small Left Sidebar</a>
                                        </li>
                                        <li>
                                            <a href="javascript:void(0);">New Header Style</a>
                                        </li>
                                        <li>
                                            <a href="javascript:void(0);">My Account</a>
                                        </li>
                                        <li>
                                            <a href="pages-coming-soon.html">Maintenance & Coming Soon</a>
                                        </li>
                                    </ul>
                                </div> <!-- end .bg-light-->
                            </div> <!-- end col-->
                        </div> <!-- end row-->
                    </div> <!-- .dropdown-menu-->
                </div> <!-- .dropdown-->
            </div> --}}<!-- end topbar-item -->
        </div>

        <div class="d-flex align-items-center gap-2">

            <!-- Search for small devices -->
            <div class="topbar-item d-flex d-xl-none">
                <button class="topbar-link btn btn-outline-primary btn-icon" data-bs-toggle="modal"
                    data-bs-target="#searchModal" type="button" aria-label="Search navigation pages">
                    <i class="ti ti-search fs-22"></i>
                </button>
            </div>

            <!-- Language Dropdown -->
            <div class="topbar-item">
                <div class="dropdown">
                    <button class="topbar-link btn btn-outline-primary btn-icon" data-bs-toggle="dropdown"
                        data-bs-offset="0,24" type="button" aria-haspopup="false" aria-expanded="false">
                        <img src="{{ asset('adminpanel/assets/images/flags/us.svg') }}" alt="user-image" class="w-100 rounded" height="18"
                            id="selected-language-image">
                    </button>

                    <div class="dropdown-menu dropdown-menu-end">
                        <!-- item-->
                        <a href="javascript:void(0);" class="dropdown-item" data-translator-lang="en">
                            <img src="{{ asset('adminpanel/assets/images/flags/us.svg') }}" alt="user-image" class="me-1 rounded" height="18"
                                data-translator-image> <span class="align-middle">English</span>
                        </a>

                        <!-- item-->
                        <a href="javascript:void(0);" class="dropdown-item" data-translator-lang="hi">
                            <img src="{{ asset('adminpanel/assets/images/flags/in.svg') }}" alt="user-image" class="me-1 rounded" height="18"
                                data-translator-image> <span class="align-middle">Hindi</span>
                        </a>

                        <!-- item-->
                        <a href="javascript:void(0);" class="dropdown-item">
                            <img src="{{ asset('adminpanel/assets/images/flags/de.svg') }}" alt="user-image" class="me-1 rounded" height="18">
                            <span class="align-middle">German</span>
                        </a>

                        <!-- item-->
                        <a href="javascript:void(0);" class="dropdown-item">
                            <img src="{{ asset('adminpanel/assets/images/flags/it.svg') }}" alt="user-image" class="me-1 rounded" height="18">
                            <span class="align-middle">Italian</span>
                        </a>

                        <!-- item-->
                        <a href="javascript:void(0);" class="dropdown-item">
                            <img src="{{ asset('adminpanel/assets/images/flags/es.svg') }}" alt="user-image" class="me-1 rounded" height="18">
                            <span class="align-middle">Spanish</span>
                        </a>

                        <!-- item-->
                        <a href="javascript:void(0);" class="dropdown-item">
                            <img src="{{ asset('adminpanel/assets/images/flags/ru.svg') }}" alt="user-image" class="me-1 rounded" height="18">
                            <span class="align-middle">Russian</span>
                        </a>

                    </div>
                </div>
            </div>

            @php $notificationPrefix = request()->routeIs('vendor.*') ? 'vendor' : 'admin'; @endphp
            @include('shared.notification-bell', ['notificationPrefix' => $notificationPrefix, 'panelBell' => true])

            <!-- Apps Dropdown -->
            {{--  <div class="topbar-item d-none d-sm-flex">
                <div class="dropdown">
                    <button class="topbar-link btn btn-outline-primary btn-icon dropdown-toggle drop-arrow-none" data-bs-toggle="dropdown" data-bs-offset="0,24" type="button" aria-haspopup="false" aria-expanded="false">
                        <i class="ti ti-apps fs-22"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end dropdown-menu-lg p-0">
                        <div class="p-2">
                            <div class="row g-0">
                                <div class="col">
                                    <a class="dropdown-icon-item" href="#">
                                        <img src="{{ asset('adminpanel/assets/images/brands/slack.svg') }}" alt="slack">
                                        <span>Slack</span>
                                    </a>
                                </div>
                                <div class="col">
                                    <a class="dropdown-icon-item" href="#">
                                        <img src="{{ asset('adminpanel/assets/images/brands/gitlab.svg') }}" alt="Github">
                                        <span>Gitlab</span>
                                    </a>
                                </div>
                                <div class="col">
                                    <a class="dropdown-icon-item" href="#">
                                        <img src="{{ asset('adminpanel/assets/images/brands/dribbble.svg') }}" alt="dribbble">
                                        <span>Dribbble</span>
                                    </a>
                                </div>
                            </div>

                            <div class="row g-0">
                                <div class="col">
                                    <a class="dropdown-icon-item" href="#">
                                        <img src="{{ asset('adminpanel/assets/images/brands/bitbucket.svg') }}" alt="bitbucket">
                                        <span>Bitbucket</span>
                                    </a>
                                </div>
                                <div class="col">
                                    <a class="dropdown-icon-item" href="#">
                                        <img src="{{ asset('adminpanel/assets/images/brands/dropbox.svg') }}" alt="dropbox">
                                        <span>Dropbox</span>
                                    </a>
                                </div>
                                <div class="col">
                                    <a class="dropdown-icon-item" href="#">
                                        <img src="{{ asset('adminpanel/assets/images/brands/google-cloud.svg') }}" alt="G Suite">
                                        <span>G Cloud</span>
                                    </a>
                                </div>
                            </div> <!-- end row-->

                            <div class="row g-0">
                                <div class="col">
                                    <a class="dropdown-icon-item" href="#">
                                        <img src="{{ asset('adminpanel/assets/images/brands/aws.svg') }}" alt="bitbucket">
                                        <span>AWS</span>
                                    </a>
                                </div>
                                <div class="col">
                                    <a class="dropdown-icon-item" href="#">
                                        <img src="{{ asset('adminpanel/assets/images/brands/digital-ocean.svg') }}" alt="dropbox">
                                        <span>Server</span>
                                    </a>
                                </div>
                                <div class="col">
                                    <a class="dropdown-icon-item" href="#">
                                        <img src="{{ asset('adminpanel/assets/images/brands/bootstrap.svg') }}" alt="G Suite">
                                        <span>Bootstrap</span>
                                    </a>
                                </div>
                            </div> <!-- end row-->
                        </div>
                    </div>
                </div>
            </div> --}}

            <!-- Button Trigger Customizer Offcanvas -->
            {{-- <div class="topbar-item d-none d-sm-flex">
                <button class="topbar-link btn btn-outline-primary btn-icon" data-bs-toggle="offcanvas" data-bs-target="#theme-settings-offcanvas" type="button">
                    <i class="ti ti-settings fs-22"></i>
                </button>
            </div> --}}

            <!-- Light/Dark Mode Button -->
            <div class="topbar-item d-none d-sm-flex">
                <button class="topbar-link btn btn-outline-primary btn-icon" id="light-dark-mode" type="button" aria-label="Toggle light or dark mode">
                    <i class="ti ti-moon fs-22"></i>
                </button>
            </div>

            <!-- User Dropdown -->
            <div class="topbar-item">
                <div class="dropdown">
                    <a class="topbar-link btn btn-outline-primary dropdown-toggle drop-arrow-none"
                        data-bs-toggle="dropdown" data-bs-offset="0,22" type="button" aria-haspopup="false"
                        aria-expanded="false">

                        @php
                            $panelGuard = request()->is('marketplace', 'marketplace/*') ? 'vendor' : 'admin';
                            $panelUser = Auth::guard($panelGuard)->user();
                            $userName = $panelUser?->name ?: 'Guest';
                            $userAvatar = $panelUser?->avatar;
                            $firstLetter = strtoupper(substr($userName, 0, 1));
                            $avatarColor = '#' . substr(hash('sha256', $userName), 0, 6);
                        @endphp

                        {{-- Show Avatar --}}
                        @if ($userAvatar && Storage::disk('public')->exists($userAvatar))
                            <img src="{{ asset('storage/' . $userAvatar) }}" width="32" height="32"
                                class="rounded-circle me-lg-2" style="object-fit: cover; width: 32px; height: 32px;"
                                alt="{{ $userName }}">
                        @else
                            <div class="avatar-circle me-lg-2"
                                style="width: 32px; height: 32px; background-color: {{ $avatarColor }}; 
                        border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; 
                        color: white; font-weight: 600; font-size: 14px; text-transform: uppercase;">
                                {{ $firstLetter }}
                            </div>
                        @endif

                        <span class="d-lg-flex flex-column gap-1 d-none">
                            <strong class="text-dark">{{ $userName }}</strong>

                        </span>
                        <i class="ti ti-chevron-down d-none d-lg-block align-middle ms-2"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end">
                        <!-- item-->
                        <div class="dropdown-header noti-title">
                            <h6 class="text-overflow m-0">Welcome !</h6>
                        </div>

                        <!-- item-->
                        @if ($panelGuard === 'admin' && Auth::guard('admin')->check())
                            @php $admin = Auth::guard('admin')->user(); @endphp
                            @if ($admin->can('view_profile'))
                                <a href="{{ route('admin.profile.index') }}" class="dropdown-item">
                                    <i class="ti ti-user-hexagon me-1 fs-17 align-middle"></i>
                                    <span class="align-middle">My Account</span>
                                </a>
                            @endif
                            @if ($admin->can('view_logs'))
                                <a href="{{ route('admin.activity-logs.index') }}" class="dropdown-item">
                                    <i class="ti ti-user-hexagon me-1 fs-17 align-middle"></i>
                                    <span class="align-middle">Activity Logs</span>
                                </a>
                            @endif
                        @elseif($panelGuard === 'vendor' && Auth::guard('vendor')->check())
                            @php $vendor = Auth::guard('vendor')->user(); @endphp
                            @if ($vendor->can('view_profile'))
                                <a href="{{ route('vendor.profile.index') }}" class="dropdown-item">
                                    <i class="ti ti-user-hexagon me-1 fs-17 align-middle"></i>
                                    <span class="align-middle">Vendor Profile</span>
                                </a>
                            @endif
                            @if ($vendor->can('view_logs'))
                                <a href="{{ route('vendor.activity-logs.index') }}" class="dropdown-item">
                                    <i class="ti ti-user-hexagon me-1 fs-17 align-middle"></i>
                                    <span class="align-middle">Activity Logs</span>
                                </a>
                            @endif
                        @endif
                        <!-- item-->
                        {{-- <a href="javascript:void(0);" class="dropdown-item">
                            <i class="ti ti-wallet me-1 fs-17 align-middle"></i>
                            <span class="align-middle">Wallet : <span class="fw-semibold">$985.25</span></span>
                        </a> --}}

                        <!-- item-->
                        {{-- <a href="javascript:void(0);" class="dropdown-item">
                            <i class="ti ti-settings me-1 fs-17 align-middle"></i>
                            <span class="align-middle">Settings</span>
                        </a> --}}

                        <!-- item-->
                        {{--  <a href="javascript:void(0);" class="dropdown-item">
                            <i class="ti ti-lifebuoy me-1 fs-17 align-middle"></i>
                            <span class="align-middle">Support</span>
                        </a> --}}

                        <div class="dropdown-divider"></div>

                        <!-- item-->
                        @if ($panelGuard === 'admin' && Auth::guard('admin')->check())
                            <form method="POST" action="{{ route('admin.lock-screen.lock') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">
                                    <i class="ti ti-lock-square-rounded me-1 fs-17 align-middle"></i>
                                    <span class="align-middle">Lock Screen</span>
                                </button>
                            </form>
                        @endif

                        <!-- item-->
                        @if ($panelGuard === 'admin' && Auth::guard('admin')->check())
                            <form method="POST" action="{{ route('admin.logout') }}" style="display: inline;">
                                @csrf
                                <button type="submit" class="dropdown-item active fw-semibold text-danger">
                                    <i class="ti ti-logout me-1 fs-17 align-middle"></i>
                                    <span class="align-middle">Sign Out</span>
                                </button>
                            </form>
                        @elseif($panelGuard === 'vendor' && Auth::guard('vendor')->check())
                            <form method="POST" action="{{ route('vendor.logout') }}" style="display: inline;">
                                @csrf
                                <button type="submit" class="dropdown-item active fw-semibold text-danger">
                                    <i class="ti ti-logout me-1 fs-17 align-middle"></i>
                                    <span class="align-middle">Sign Out</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
<!-- Topbar End -->
