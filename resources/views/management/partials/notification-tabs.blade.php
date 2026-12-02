<ul class="nav nav-tabs mb-3" aria-label="Notification settings">
    @foreach (['index'=>'Notification Inbox','preferences'=>'Preferences'] as $section => $label)
        <li class="nav-item"><a class="nav-link {{ request()->routeIs($notificationPrefix.'.notifications.'.$section) ? 'active' : '' }}" href="{{ route($notificationPrefix.'.notifications.'.$section) }}">{{ $label }}</a></li>
    @endforeach
    @if ($notificationPrefix === 'admin' && auth('admin')->user()?->hasRole('super_admin'))
        @foreach (['global'=>'Global Settings','templates'=>'Email Templates','deliveries'=>'Email Delivery History'] as $section => $label)
            @if (\Illuminate\Support\Facades\Route::has('admin.notifications.'.$section))
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.notifications.'.$section) ? 'active' : '' }}" href="{{ route('admin.notifications.'.$section) }}">{{ $label }}</a></li>
            @endif
        @endforeach
    @endif
</ul>
