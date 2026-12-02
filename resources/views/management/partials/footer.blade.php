<footer class="footer">
    <div class="page-container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>&copy; {{ now()->year }} {{ $websiteSettings->website_name ?? config('app.name') }}</span>
        <span class="text-muted">{{ request()->routeIs('vendor.*') ? 'Vendor Panel' : 'Admin Panel' }}</span>
    </div>
</footer>
