@if(!$canViewActivity)
<p class="text-muted">You do not have permission to view this activity history.</p>
@else
<p class="text-muted">Latest 20 recorded requests. HTTP status does not prove a business action succeeded.</p>
<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Time</th><th>Route</th><th>Method</th><th>HTTP status</th></tr></thead><tbody>
@forelse($recentActivity as $event)
<tr><td>{{ $event->created_at }}</td><td>{{ $event->route_name }}</td><td>{{ $event->method }}</td><td>{{ $event->status }}</td></tr>
@empty
<tr><td colspan="4">No recorded activity.</td></tr>
@endforelse
</tbody></table></div>
@endif
