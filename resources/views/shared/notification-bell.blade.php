@php
    $socketActor = auth($notificationPrefix === 'frontend' ? 'web' : $notificationPrefix)->user();
    $socketEnabled = $socketActor && \App\Services\NotificationRealtime::enabled();
@endphp
<div class="{{ $panelBell ? 'topbar-item position-relative' : 'relative' }}" data-notification-bell @if($socketEnabled) data-socket-channel="{{ \App\Services\NotificationRealtime::channel($socketActor->getMorphClass(), (int)$socketActor->id) }}" data-socket-auth="{{ route($notificationPrefix.'.notifications.socket-auth') }}" data-socket-key="{{ config('notification_realtime.key') }}" data-socket-host="{{ config('notification_realtime.browser_host') }}" data-socket-port="{{ config('notification_realtime.browser_port') }}" data-socket-tls="{{ config('notification_realtime.browser_tls') ? '1' : '0' }}" @endif data-feed="{{ route($notificationPrefix.'.notifications.feed') }}" data-read-all="{{ route($notificationPrefix.'.notifications.read-all') }}" data-csrf="{{ csrf_token() }}">
    <button type="button" class="{{ $panelBell ? 'topbar-link btn btn-outline-primary' : 'border rounded px-2 py-1' }}" data-bell-toggle aria-expanded="false" aria-label="Notifications">
        @if($panelBell)<i class="ti ti-bell fs-22" aria-hidden="true"></i>@else<span aria-hidden="true">🔔</span>@endif
        <span data-bell-count aria-live="polite"></span>
    </button>
    <div data-bell-menu hidden class="{{ $panelBell ? 'card shadow p-3' : 'bg-white border rounded shadow p-3' }}" style="position:absolute;right:0;top:100%;width:min(320px,85vw);z-index:1050;max-height:65vh;overflow:auto">
        <strong>Notifications</strong>
        <button type="button" data-bell-all class="{{ $panelBell ? 'btn btn-sm btn-link' : 'text-blue-600 text-sm' }}">Mark all as read</button>
        <p data-bell-status role="status"></p>
        <div data-bell-items></div>
        <a href="{{ route($notificationPrefix.'.notifications.index') }}" class="{{ $panelBell ? 'btn btn-link' : 'text-blue-600' }}">View all notifications</a>
    </div>
</div>
@once
<script src="{{ asset('js/notification-bell.js') }}" defer></script>
@endonce

@if($socketEnabled)
    @once
        @vite('resources/js/notification-realtime.js')
    @endonce
@endif
