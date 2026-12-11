@extends('frontend.layouts.app')
@section('title',$page->title)
@section('seo')
<meta name="description" content="{{ $page->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($page->body ?? ''),160) }}">
@endsection
@section('social_description', $page->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($page->body ?? ''),160))

@section('content')
<article class="bg-white border rounded-lg p-6 max-w-4xl mx-auto"><h1 class="text-2xl font-bold mb-5">{{ $page->title }}</h1><div class="whitespace-pre-wrap break-words leading-relaxed">{{ $page->body }}</div>
@if($page->slug === 'about-us')
    <section class="mt-6 border-t pt-4">
        <h2 class="text-lg font-semibold">{{ $websiteSettings->website_name ?? config('app.name') }}</h2>
        <p>{{ $websiteSettings->website_tagline ?? '' }}</p>
        <p class="whitespace-pre-wrap break-words">{{ $websiteSettings->website_description ?? '' }}</p>
    </section>
@endif
@if($page->slug === 'contact-us')
    <section class="mt-6 border-t pt-4 space-y-2">
        <h2 class="text-lg font-semibold">Contact information</h2>
        @foreach(['contact_email'=>'Email','contact_phone'=>'Phone','contact_whatsapp'=>'WhatsApp'] as $field=>$label)
            @if(!empty($websiteSettings?->{$field}))<p><strong>{{ $label }}:</strong> {{ $websiteSettings->{$field} }}</p>@endif
        @endforeach
        @php $address = implode(', ', array_filter([$websiteSettings->contact_address ?? '', $websiteSettings->contact_city ?? '', $websiteSettings->contact_state ?? '', $websiteSettings->contact_postal_code ?? '', $websiteSettings->contact_country ?? ''])); @endphp
        @if($address !== '')<p><strong>Address:</strong> {{ $address }}</p>@endif
        @if(in_array(parse_url($websiteSettings->contact_map_url ?? '', PHP_URL_SCHEME), ['http','https'], true))<p><a class="text-blue-600 underline" href="{{ $websiteSettings->contact_map_url }}" rel="noopener noreferrer">View map</a></p>@endif
        @if($websiteSettings->footer_show_social_icons ?? false)
            <div class="flex flex-wrap gap-3">
                @foreach(['facebook','twitter','instagram','linkedin','youtube','pinterest','tiktok'] as $network)
                    @php $url = $websiteSettings?->{'social_'.$network}; @endphp
                    @if(in_array(parse_url($url ?? '', PHP_URL_SCHEME), ['http','https'], true))<a class="text-blue-600 underline" href="{{ $url }}" rel="noopener noreferrer">{{ ucfirst($network) }}</a>@endif
                @endforeach
            </div>
        @endif
        @if(empty($websiteSettings->contact_email) && empty($websiteSettings->contact_phone) && empty($websiteSettings->contact_whatsapp) && $address === '')<p>Support contact details have not been configured yet.</p>@endif
    </section>
@endif
@if(in_array($page->slug, ['shipping-policy','cancellation-policy','exchange-policy','return-refund-policy','seller-policy','commission-policy'], true))
    <section class="mt-6 border-t pt-4 space-y-2">
        @if($page->slug === 'shipping-policy')<p>See your cart and checkout for the applicable shipping charges.</p>@endif
        @if($page->slug === 'exchange-policy')<p>Check your order details for available exchange actions. Eligibility is determined by the current shop and product settings and order status.</p>@endif
        @if($page->slug === 'cancellation-policy')<p>Check your order details for available cancellation actions.</p>@endif
        @if(\App\Models\CmsPage::where('slug','contact-us')->where('is_published',true)->exists())
            <p><a class="text-blue-600 underline" href="{{ url('/pages/contact-us') }}">Contact support</a></p>
        @endif
    </section>
@endif
</article>
@endsection
