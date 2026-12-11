<?php
namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use App\Services\StorefrontPages;

class CmsPageController extends Controller
{
    public function show(string $slug)
    {
        $page = CmsPage::where('slug', $slug)->where('is_published', true)->firstOrFail();
        $view = StorefrontPages::view('frontend.pages.cms');
        $data = compact('page');
        return response()->view($view, $data)->header('Cache-Control', 'no-store');
    }
}
