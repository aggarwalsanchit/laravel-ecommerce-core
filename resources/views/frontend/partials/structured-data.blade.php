@php
    $homeUrl = route('frontend.home');
    $graph = [];
    $organization = ['@type'=>'Organization','@id'=>$homeUrl.'#organization','name'=>$siteName,'url'=>$homeUrl];
    if (!empty($websiteSettings->logo_light)) {
        $organization['logo'] = asset('storage/'.$websiteSettings->logo_light);
    }
    if (request()->routeIs('frontend.home') && !request()->query('page')) {
        $graph[] = $organization;
        $graph[] = ['@type'=>'WebSite','@id'=>$homeUrl.'#website','url'=>$homeUrl,'name'=>$siteName,'publisher'=>['@id'=>$homeUrl.'#organization']];
    }
    $crumbs = [['name'=>'Home','item'=>$homeUrl]];
    if (request()->routeIs('frontend.products.show') && isset($product)) {
        $crumbs[] = ['name'=>'Products','item'=>route('frontend.products.index')];
        $crumbs[] = ['name'=>$product->name,'item'=>$canonical];
        $schemaProduct = ['@type'=>'Product','@id'=>$canonical.'#product','name'=>$product->name,'url'=>$canonical];
        if (trim((string)$product->description) !== '') {
            $schemaProduct['description'] = strip_tags($product->description);
        }
        if ($product->storefront_image) {
            $schemaProduct['image'] = url(Storage::url($product->storefront_image));
        }
        if ($ratingTotal > 0 && $ratingAverage >= 1 && $ratingAverage <= 5) {
            $schemaProduct['aggregateRating'] = ['@type'=>'AggregateRating','ratingValue'=>round($ratingAverage,1),'reviewCount'=>(int)$ratingTotal,'bestRating'=>5,'worstRating'=>1];
        }
        // Only publish a single offer when the displayed price is unambiguous.
        if ($product->variants->isEmpty() && is_numeric($product->price) && (float)$product->price >= 0 && isset($unitPrice)) {
            $offer = ['@type'=>'Offer','url'=>$canonical,'price'=>number_format((float)$unitPrice,2,'.',''),'priceCurrency'=>'INR','availability'=>'https://schema.org/'.($product->stock_status === 'instock' && (!$product->track_stock || $product->stock_quantity > 0) ? 'InStock' : 'OutOfStock')];
            if ($product->shop) {
                $offer['seller'] = ['@type'=>'Organization','name'=>$product->shop->shop_name,'url'=>route('frontend.shops.show',$product->shop->shop_slug)];
            }
            $schemaProduct['offers'] = $offer;
        }
        $graph[] = $schemaProduct;
    } elseif (request()->routeIs('frontend.shops.show') && isset($shop)) {
        $crumbs[] = ['name'=>$shop->shop_name,'item'=>$canonical];
        $sellerSchema = ['@type'=>'Organization','name'=>$shop->shop_name,'url'=>route('frontend.shops.show',$shop->shop_slug)];
        if ($shop->shop_logo) $sellerSchema['logo'] = asset('storage/'.$shop->shop_logo);
        $graph[] = $sellerSchema;
    } elseif (request()->routeIs('frontend.products.index')) {
        $crumbs[] = ['name'=>'Products','item'=>$canonical];
    } elseif (request()->routeIs('frontend.pages.show') && isset($page)) {
        $crumbs[] = ['name'=>$page->title,'item'=>$canonical];
    }
    if (count($crumbs)>1) {
        $items = [];
        foreach ($crumbs as $i=>$crumb) $items[] = ['@type'=>'ListItem','position'=>$i+1]+$crumb;
        $graph[] = ['@type'=>'BreadcrumbList','itemListElement'=>$items];
    }
    $structuredJson = json_encode(['@context'=>'https://schema.org','@graph'=>$graph], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE);
@endphp
@if($graph && $structuredJson)
<script type="application/ld+json">{!! $structuredJson !!}</script>
@endif
