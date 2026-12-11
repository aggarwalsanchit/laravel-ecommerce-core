@php
    $mapProvider = \App\Models\WebsiteSetting::current()?->map_provider;
@endphp
@if(in_array($mapProvider,['ola','google'],true))
<section class="vendor-location-card mb-3" id="vendor-location" data-provider="{{ $mapProvider }}" data-key="{{ config('location_maps.'.$mapProvider.'.browser') }}" data-url="{{ route('vendor.location.search') }}" data-token="{{ csrf_token() }}">
    <h6>Shop location on map</h6>
    <p class="small text-muted">Search your address above to open the map automatically, or open it manually. Click or drag the pin to your exact shop entrance before saving.</p>
    <button type="button" class="btn btn-sm btn-outline-primary mb-2" id="vendor-location-load">Open map</button>
    <div id="vendor-location-map" hidden aria-label="Shop location map"></div>
    <div class="mt-2"><span id="vendor-location-status" role="status" aria-live="polite" class="small"></span></div>
    <div class="row mt-2"><div class="col-6"><label for="shop_latitude">Latitude</label><input class="form-control" type="number" step="any" min="-90" max="90" name="latitude" id="shop_latitude" value="{{ old('latitude',$shop->latitude) }}"></div><div class="col-6"><label for="shop_longitude">Longitude</label><input class="form-control" type="number" step="any" min="-180" max="180" name="longitude" id="shop_longitude" value="{{ old('longitude',$shop->longitude) }}"></div></div>
    <button type="button" class="btn btn-sm btn-outline-secondary mt-2" id="vendor-location-clear">Clear pin</button>
    <small class="d-block text-muted mt-2">Map and suggestions by {{ $mapProvider === 'google' ? 'Google Maps' : 'Ola Maps' }}. Verify the final address and coordinates yourself.</small>
</section>
@endif
