<h1>{{ $global ? 'Global email notification settings' : 'Notification preferences' }}</h1>
<p>These settings control email delivery only. Database notifications remain enabled. The server email switch and global settings override personal preferences.</p>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<a href="{{ route($prefix.'.notifications.index') }}">Back to notifications</a>
@if($canGlobal)<p><a href="{{ route($global?'admin.notifications.preferences':'admin.notifications.global') }}">{{ $global?'Personal preferences':'Global settings' }}</a></p>@endif
<form method="POST" action="{{ route($global?'admin.notifications.global.update':$prefix.'.notifications.preferences.update') }}">@csrf
@foreach($events as $key=>$label)
<div class="my-3"><input type="hidden" name="events[{{ $key }}]" value="0"><label><input type="checkbox" name="events[{{ $key }}]" value="1" @checked(old('events.'.$key,$values[$key]??true))> {{ $label }} — email</label></div>
@endforeach
@if($global)<label>Confirm admin password <input type="password" name="password" required autocomplete="current-password"></label>@endif
<button type="submit" class="btn btn-primary">Save preferences</button></form>
