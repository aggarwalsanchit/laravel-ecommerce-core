@extends('management.layouts.app')

@section('title', 'Notifications')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Notifications</h4>
                    <p class="text-muted mb-0">Manage your notifications</p>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route($prefix . '.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Notifications</li>
                    </ol>
                </div>
            </div>

            @include('management.partials.notification-tabs', ['notificationPrefix' => $prefix])
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h3 class="card-title mb-0">Notification Inbox <span class="badge bg-primary-subtle text-primary ms-1">{{ $unread }} unread</span></h3>
                            <div class="d-flex gap-2 flex-wrap">
                                <a href="{{ route($prefix . '.notifications.preferences') }}" class="btn btn-outline-secondary">
                                    <i class="ti ti-settings me-1"></i> Preferences
                                </a>
                                <form method="POST" action="{{ route($prefix . '.notifications.read-all') }}">
                                    @csrf
                                    <button type="submit" class="btn btn-primary" @disabled(!$unread)>
                                        <i class="ti ti-check me-1"></i> Mark all as read
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover text-nowrap mb-0">
                                    <thead class="bg-dark-subtle">
                                        <tr>
                                            <th class="ps-3">Notification</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($rows as $notice)
                                            <tr>
                                                <td class="ps-3">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="avatar-sm bg-light rounded d-flex align-items-center justify-content-center flex-shrink-0">
                                                            <i class="ti ti-bell text-primary"></i>
                                                        </div>
                                                        <div class="text-wrap text-break">
                                                            <span class="fw-semibold">{{ $notice->data['title'] ?? 'Notification' }}</span>
                                                            <div class="small text-muted">{{ $notice->data['message'] ?? '' }}</div>
                                                            @if (isset($notice->data['order_id']))
                                                                <div class="small text-muted">Order #{{ $notice->data['order_id'] }}</div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    @if ($notice->read_at)
                                                        <span class="badge bg-success"><i class="ti ti-check"></i> Read</span>
                                                    @else
                                                        <span class="badge bg-warning"><i class="ti ti-clock"></i> Unread</span>
                                                    @endif
                                                </td>
                                                <td>{{ $notice->created_at->format('d M Y H:i') }}</td>
                                                <td class="pe-3 text-center">
                                                    <div class="hstack gap-1 justify-content-center">
                                                        @if ($prefix === 'admin' && isset($notice->data['review_shop_id']) && auth('admin')->user()->can('view_vendors') && auth('admin')->user()->can('approve_vendors'))
                                                            <a class="btn btn-soft-primary btn-sm" href="{{ route('admin.vendors.show', $notice->data['review_shop_id']) }}">Review Shop</a>
                                                        @endif
                                                        @if ($prefix === 'admin' && isset($notice->data['product_review_id']) && auth('admin')->user()->can('view_all_products') && auth('admin')->user()->can('edit_all_products'))
                                                            <a class="btn btn-soft-primary btn-sm" href="{{ route('admin.products.show', $notice->data['product_review_id']) }}">Review Product</a>
                                                        @endif
                                                        @if ($prefix === 'admin' && isset($notice->data['catalog_review_kind'], $notice->data['catalog_review_id']) && \App\Services\BusinessAlerts::canReviewCatalog(auth('admin')->user(), $notice->data['catalog_review_kind']))
                                                            <a class="btn btn-soft-primary btn-sm" href="{{ route('admin.'.$notice->data['catalog_review_kind'].'.requests.show', $notice->data['catalog_review_id']) }}">Review Request</a>
                                                        @endif
                                                        @if ($prefix === 'admin' && isset($notice->data['attribute_review_kind'], $notice->data['attribute_review_id']) && auth('admin')->user()->can('view_attributes') && auth('admin')->user()->can('edit_attributes'))
                                                            <a class="btn btn-soft-primary btn-sm" href="{{ route($notice->data['attribute_review_kind'] === 'value' ? 'admin.attributes.value-requests.show' : 'admin.attributes.requests.show', $notice->data['attribute_review_id']) }}">Review Request</a>
                                                        @endif
                                                        @if (!$notice->read_at)
                                                            <form method="POST" action="{{ route($prefix . '.notifications.read', $notice->id) }}">
                                                                @csrf
                                                                <button type="submit" class="btn btn-soft-success btn-icon btn-sm rounded-circle" data-bs-toggle="tooltip" title="Mark as read" aria-label="Mark as read">
                                                                    <i class="ti ti-check"></i>
                                                                </button>
                                                            </form>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-5 table-empty">
                                                    <div class="empty-state">
                                                        <i class="ti ti-bell-off fs-24 text-muted"></i>
                                                        <h5 class="mt-3">No Notifications Found</h5>
                                                        <p class="text-muted">You have no notifications yet.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-3">
                                {{ $rows->appends(request()->query())->links('pagination::bootstrap-5') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
