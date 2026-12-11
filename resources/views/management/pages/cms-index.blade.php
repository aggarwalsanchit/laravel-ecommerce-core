@extends('management.layouts.app')
@section('title','Storefront CMS Pages')
@section('content')
<div class="page-content"><div class="page-container">
<div class="page-title-head d-flex align-items-center gap-2"><h4 class="fs-18 text-uppercase fw-bold flex-grow-1">Storefront CMS Pages</h4><a class="btn btn-primary" href="{{ route('admin.cms-pages.create') }}"><i class="ti ti-plus"></i> Create page</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="card" data-panel-ajax-region="cms"><div class="card-body"><form method="GET" class="d-flex gap-2"><select name="status" class="form-select w-auto"><option value="">All statuses</option><option value="draft" @selected($status==='draft')>Draft</option><option value="published" @selected($status==='published')>Published</option></select><button class="btn btn-primary">Filter</button></form></div>
<div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Title</th><th>Slug</th><th>Status</th><th>Updated</th><th>Actions</th></tr></thead><tbody>
@forelse($pages as $page)<tr><td>{{ $page->title }}</td><td>{{ $page->slug }}</td><td>{{ $page->is_published ? 'Published' : 'Draft' }}</td><td>{{ $page->updated_at }}</td><td><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.cms-pages.edit',$page->id) }}">Edit</a>@if($page->is_published)<a class="btn btn-sm btn-outline-secondary" href="{{ route(config('storefront.enabled') ? 'frontend.storefront.pages.show' : 'frontend.pages.show',$page->slug) }}">View</a>@endif</div></td></tr>@empty<tr><td colspan="5" class="text-center table-empty">No pages found.</td></tr>@endforelse
</tbody></table></div><div class="card-body">{{ $pages->links('pagination::bootstrap-5') }}</div></div></div></div>
@endsection
