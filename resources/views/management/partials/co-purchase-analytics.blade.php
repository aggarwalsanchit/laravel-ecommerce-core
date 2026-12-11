<div class="card mb-4">
    <div class="card-header"><h5 class="mb-0">Frequently Bought Together Analytics</h5></div>
    <div class="card-body">
        <p class="text-muted">Top 20 product pairs in the selected order date range. Each paid order counts once per pair. Storefront recommendations use all eligible historical orders and require at least two shared orders.</p>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>SR No.</th><th>Product</th><th>Bought with</th><th class="text-end">Shared orders</th></tr></thead>
                <tbody>
                @forelse($coPurchasePairs as $pair)
                    <tr><td>{{ $loop->iteration }}</td><td>{{ $pair->first_name }} (#{{ $pair->first_id }})</td><td>{{ $pair->second_name }} (#{{ $pair->second_id }})</td><td class="text-end">{{ number_format($pair->together_count) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No eligible co-purchases in this date range.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
