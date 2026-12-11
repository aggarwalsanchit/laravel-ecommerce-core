<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Coming Soon | {{ $settings?->website_name ?: config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/coming-soon.css') }}?v=1">
</head>
<body>
    <main class="launch-card">
        @if($settings?->logo_light)
            <img class="launch-logo" src="{{ asset('storage/'.$settings->logo_light) }}" alt="{{ $settings->website_name }}">
        @else
            <p class="launch-brand">{{ $settings?->website_name ?: config('app.name') }}</p>
        @endif
        <p class="launch-eyebrow">Something new is coming</p>
        <h1>Coming soon.</h1>
        <p class="launch-description">We're preparing a new experience for you. Check back soon.</p>
        @if($settings?->contact_email)
            <a class="launch-contact" href="mailto:{{ $settings->contact_email }}">Contact us</a>
        @endif
    </main>
</body>
</html>
