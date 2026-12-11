@extends('management.layouts.app')
@section('title','Homepage Sections')
@section('content')
<div class="page-content"><div class="page-container" data-panel-ajax-region="update3-homepage-sections">
@include('management.partials.page-heading', ['heading' => 'Homepage Sections', 'description' => 'Configure homepage sections and display order.'])

@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="card"><div class="card-body">Lower display order appears first. Empty collections are hidden.</div><div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Section</th><th>Configuration</th></tr></thead><tbody>
@foreach($sections as $section)<tr><td>{{ \App\Services\HomepageSections::DEFAULTS[$section->section_key] }}</td><td><form data-panel-ajax-mutation method="POST" action="{{ route('admin.homepage-sections.save',$section->section_key) }}" class="d-flex gap-2 align-items-end">@csrf
<div><label class="form-label">Heading</label><input class="form-control" name="heading" value="{{ $section->heading }}" maxlength="120" required></div>
<div><label class="form-label">Visibility</label><select class="form-select" name="enabled"><option value="1" @selected($section->enabled)>Visible</option><option value="0" @selected(!$section->enabled)>Hidden</option></select></div>
<div><label class="form-label">Order</label><input class="form-control" type="number" name="sort_order" value="{{ $section->sort_order }}" min="0" max="100000" required></div>
<div><label class="form-label">Limit</label><input class="form-control" type="number" name="item_limit" value="{{ $section->item_limit }}" min="1" max="{{ $section->section_key==='banners'?5:24 }}" required></div><button class="btn btn-primary">Save</button></form></td></tr>@endforeach
</tbody></table></div></div></div></div>
@endsection
