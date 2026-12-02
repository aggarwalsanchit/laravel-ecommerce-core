@extends('management.layouts.app')
@section('title','Customer Reviews')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading', ['heading' => 'Customer Reviews', 'description' => 'Moderate customer product reviews.'])

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach
<div class="card"><div class="card-body"><form method="GET" class="row g-2"><div class="col-md-4"><label class="form-label">Visibility</label><select name="status" class="form-select"><option value="">All</option><option value="approved" @selected(request('status')==='approved')>Approved</option><option value="hidden" @selected(request('status')==='hidden')>Hidden / pending</option></select></div><div class="col-md-4"><label class="form-label">Rating</label><select name="rating" class="form-select"><option value="">All</option>@for($i=5;$i>=1;$i--)<option value="{{ $i }}" @selected((string)request('rating')===(string)$i)>{{ $i }}/5</option>@endfor</select></div><div class="col-md-4 align-self-end"><button class="btn btn-primary">Filter</button> <a class="btn btn-light" href="{{ route('admin.customers.reviews') }}">Clear</a></div></form></div>
<div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Product / customer</th><th>Rating</th><th>Review</th><th>Moderation</th></tr></thead><tbody>
@forelse($reviews as $review)<tr><td>{{ $review->product?->name ?? 'Unavailable product' }}<br>{{ $review->user?->name ?? 'Customer' }}</td><td>{{ $review->rating }}/5</td><td class="text-wrap" style="min-width:220px">{{ $review->comment }}</td><td><form method="POST" action="{{ route('admin.customers.moderate',$review) }}">@csrf @method('PATCH')<select aria-label="Visibility" class="form-select mb-2" name="is_approved"><option value="0" @selected(!$review->is_approved)>Hidden</option><option value="1" @selected($review->is_approved)>Approved</option></select><textarea aria-label="Admin reply" class="form-control mb-2" name="admin_reply" maxlength="2000">{{ $review->admin_reply }}</textarea><button class="btn btn-primary btn-sm">Save</button></form></td></tr>@empty<tr><td colspan="4">No reviews found.</td></tr>@endforelse
</tbody></table></div><div class="card-body">{{ $reviews->links('pagination::bootstrap-5') }}</div></div></div></div>
@endsection
