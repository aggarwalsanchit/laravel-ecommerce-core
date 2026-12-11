@extends('management.layouts.app')
@section('title','FAQs')
@section('content')
<div class="page-content"><div class="page-container" data-panel-ajax-region="update3-cms-faqs">
@include('management.partials.page-heading', ['heading' => 'FAQ Management', 'description' => 'Manage frequently asked questions and categories.'])
<div class="mb-3"><a class="btn btn-outline-primary" href="{{ route('admin.cms-faq.index','categories') }}">Categories</a> <a class="btn btn-outline-primary" href="{{ route('admin.cms-faq.index','faqs') }}">Questions</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="card"><div class="card-body"><h5>Create {{ $kind==='categories'?'category':'question' }}</h5><form data-panel-ajax-mutation method="POST" action="{{ route('admin.cms-faq.store',$kind) }}">@csrf @include('management.pages.cms-faq-fields',['row'=>null])</form></div></div>
<div class="card"><div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Title / question</th><th>Status</th><th>Sort</th><th>Actions</th></tr></thead><tbody>@foreach($rows as $row)<tr><td>{{ $row->title ?? $row->question }}</td><td>{{ $row->is_published?'Published':'Draft' }}</td><td>{{ $row->sort_order }}</td><td><details><summary>Edit</summary><form data-panel-ajax-mutation method="POST" action="{{ route('admin.cms-faq.update',[$kind,$row->id]) }}">@csrf @method('PUT') @include('management.pages.cms-faq-fields')</form></details><form data-panel-ajax-mutation method="POST" action="{{ route('admin.cms-faq.destroy',[$kind,$row->id]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>@endforeach</tbody></table></div><div class="card-body">{{ $rows->links('pagination::bootstrap-5') }}</div></div></div></div>
@endsection