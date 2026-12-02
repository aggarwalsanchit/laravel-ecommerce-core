@extends('management.layouts.app')
@section('title','Product Questions')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading', ['heading' => 'Product Questions', 'description' => 'Review and manage product questions.'])
<div class="card"><div class="card-body">

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach
<form method="GET" class="row g-2 mb-3"><div class="col-md-4"><select name="status" class="form-select"><option value="">All statuses</option>@foreach(['pending','approved','answered','unanswered'] as $s)<option value="{{ $s }}" @selected($status===$s)>{{ ucfirst($s) }}</option>@endforeach</select></div><div class="col-auto"><button class="btn btn-primary">Filter</button></div></form>
<div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Product</th><th>Question / Answer</th><th>Status</th><th>Actions</th></tr></thead><tbody>
@forelse($rows as $q)<tr><td>{{ $q->product?->name }}</td><td class="text-wrap">{{ $q->question }}<p class="text-muted">{{ $q->answer?->answer }}</p></td><td>{{ $q->is_approved?'Approved':'Hidden / pending' }}<br>{{ $q->is_answered?'Answered':'Unanswered' }}</td><td>
@if($canWrite)<form method="POST" action="{{ route($panel.'.product-questions.update',$q->id) }}">@csrf<input type="hidden" name="action" value="answer"><textarea name="answer" class="form-control mb-2" maxlength="2000" required>{{ $q->answer?->answer }}</textarea><button class="btn btn-sm btn-primary">Save answer for moderation</button></form>
@if($panel==='admin')<form method="POST" action="{{ route('admin.product-questions.update',$q->id) }}" class="mt-2">@csrf<button name="action" value="approve" class="btn btn-sm btn-success">Approve</button> <button name="action" value="hide" class="btn btn-sm btn-secondary">Hide</button></form>@endif @endif
</td></tr>@empty<tr><td colspan="4">No questions.</td></tr>@endforelse</tbody></table></div>{{ $rows->links('pagination::bootstrap-5') }}
</div></div></div></div>
@endsection
