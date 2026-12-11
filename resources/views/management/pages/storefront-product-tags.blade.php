@extends('management.layouts.app')
@section('title','Product Tags')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading',['heading'=>'Product Tags','description'=>'Manage reusable product badges, custom colors and display priority.'])
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if(!$available)
<div class="alert alert-info">Run the new product tag migration using php artisan migrate.</div>
@else
<div class="alert alert-info">Flash Sale is reserved for an active countdown. Tags are display labels only and do not change prices, discounts, stock or product ranking. Lower priority numbers appear first.</div>
@if($canWrite)
<div class="card"><div class="card-header"><h5 class="mb-0">Create {{ $panel==='admin'?'shared':'shop' }} tag</h5></div><div class="card-body"><form action="{{ route($panel.'.storefront-tags.store') }}" method="POST">@csrf
@include('management.partials.storefront-tag-fields',['tag'=>null,'prefix'=>'new'])
<button class="btn btn-primary mt-3" type="submit">Create tag</button></form></div></div>
@endif
<div class="card"><div class="card-body"><form method="GET" class="d-flex align-items-end gap-2"><div class="flex-grow-1"><label class="form-label" for="tag-search">Search tags</label><input class="form-control" name="q" id="tag-search" value="{{ $search }}"></div><button class="btn btn-primary">Search</button><a class="btn btn-light" href="{{ route($panel.'.storefront-tags.index') }}">Reset</a></form></div></div>
<div class="card"><div class="card-header"><h5 class="mb-0">Tag library</h5></div><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Sr. No.</th><th>Tag</th><th>Availability</th><th>Background / Text</th><th>Priority</th><th>Status</th><th>Actions</th></tr></thead><tbody>
@forelse($rows as $tag)
<tr><td>{{ $rows->firstItem()+$loop->index }}</td><td><span class="badge" style="background-color:{{ \App\Services\StorefrontProductTags::hex($tag->background_color,'#171717') }};color:{{ \App\Services\StorefrontProductTags::hex($tag->text_color,'#FFFFFF') }}">{{ $tag->name }}</span></td><td>{{ $tag->product_id?'Product: '.($tag->product_name ?? '#'.$tag->product_id):($tag->shop_id?'Shop: '.($tag->shop_name ?? '#'.$tag->shop_id):'All shops') }}</td><td>{{ $tag->background_color }} / {{ $tag->text_color }}</td><td>{{ $tag->sort_order }}</td><td>{{ $tag->is_active?'Active':'Disabled' }}</td><td>
@if($canWrite && ($panel==='admin' || (int)$tag->shop_id===$shop))
<button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#tag-edit-{{ $tag->id }}" aria-controls="tag-edit-{{ $tag->id }}" aria-expanded="false">Edit</button>
@else
<span class="text-muted">Read only</span>
@endif
</td></tr>
@if($canWrite && ($panel==='admin' || (int)$tag->shop_id===$shop))
<tr><td class="p-0 border-0" colspan="7"><div class="collapse" id="tag-edit-{{ $tag->id }}"><form class="p-3" method="POST" action="{{ route($panel.'.storefront-tags.update',$tag->id) }}">@csrf @method('PUT')
@include('management.partials.storefront-tag-fields',['tag'=>$tag,'prefix'=>'edit-'.$tag->id])
<button class="btn btn-sm btn-primary mt-3" type="submit">Save changes</button></form></div></td></tr>
@endif
@empty
<tr><td colspan="7" class="text-center py-4">No matching tags.</td></tr>
@endforelse
</tbody></table></div><div class="card-footer">{{ $rows->links() }}</div></div>
@endif
</div></div>
@endsection
