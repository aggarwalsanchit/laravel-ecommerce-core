@extends('management.layouts.app')
@section('title',$page->exists ? 'Edit CMS Page' : 'Create CMS Page')
@section('content')
<div class="page-content"><div class="page-container"><div class="page-title-head d-flex align-items-center gap-2"><h4 class="fs-18 text-uppercase fw-bold flex-grow-1">{{ $page->exists ? 'Edit page' : 'Create page' }}</h4><a href="{{ route('admin.cms-pages.index') }}" class="btn btn-outline-secondary">Back</a></div>
@if($errors->any())<div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><div class="card-body"><form method="POST" action="{{ $page->exists ? route('admin.cms-pages.update',$page->id) : route('admin.cms-pages.store') }}">@csrf @if($page->exists) @method('PUT') @endif
<div class="mb-3"><label class="form-label" for="title">Title</label><input id="title" name="title" class="form-control" maxlength="150" required value="{{ old('title',$page->title) }}"></div>
<div class="mb-3"><label class="form-label" for="slug">URL slug</label><input id="slug" name="slug" class="form-control" maxlength="150" pattern="[a-z0-9]+(-[a-z0-9]+)*" required value="{{ old('slug',$page->slug) }}"><small>Lowercase letters, numbers and hyphens. Changing a published slug breaks its previous URL.</small></div>
<div class="mb-3"><label class="form-label" for="body">Page content (plain text)</label><textarea id="body" name="body" class="form-control" rows="14" maxlength="50000" required>{{ old('body',$page->body) }}</textarea></div>
<div class="mb-3"><label class="form-label" for="meta_description">SEO description</label><textarea id="meta_description" name="meta_description" class="form-control" maxlength="255" rows="2">{{ old('meta_description',$page->meta_description) }}</textarea></div>
<div class="mb-3"><label class="form-label" for="is_published">Publication</label><select id="is_published" name="is_published" class="form-select"><option value="0" @selected(!old('is_published',$page->is_published))>Draft</option><option value="1" @selected(old('is_published',$page->is_published))>Published</option></select></div><button class="btn btn-primary">Save page</button></form>
@if($page->exists)<hr><form method="POST" action="{{ route('admin.cms-pages.destroy',$page->id) }}" onsubmit="return confirm('Permanently delete this page?')">@csrf @method('DELETE')<button class="btn btn-outline-danger">Delete page</button></form>@endif
</div></div></div></div>
@endsection
