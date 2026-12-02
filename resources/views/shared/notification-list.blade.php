<p><a href="{{ route($prefix.'.notifications.preferences') }}">Notification preferences</a></p>
<p>{{ $unread }} unread notifications</p>
<form method="POST" action="{{ route($prefix.'.notifications.read-all') }}">@csrf<button class="btn btn-primary" type="submit">Mark all as read</button></form>
@forelse($rows as $notice)
<article class="border rounded p-3 my-2"><strong>{{ $notice->data['title'] ?? 'Notification' }}</strong> @if(!$notice->read_at)<span> • New</span>@endif
<p>{{ $notice->data['message'] ?? '' }}</p><small>{{ $notice->created_at->format('d M Y H:i') }}</small>
@if(isset($notice->data['order_id']))<p>Order #{{ $notice->data['order_id'] }}</p>@endif
@if(!$notice->read_at)<form method="POST" action="{{ route($prefix.'.notifications.read',$notice->id) }}">@csrf<button class="btn btn-secondary" type="submit">Mark as read</button></form>@endif</article>
@empty<p>No notifications yet.</p>@endforelse
{{ $rows->links() }}
