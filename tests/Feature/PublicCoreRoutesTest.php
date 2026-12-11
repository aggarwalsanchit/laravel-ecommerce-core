<?php
namespace Tests\Feature;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class PublicCoreRoutesTest extends TestCase
{
    public function test_public_route_boundary(): void
    {
        if (config('storefront.enabled')) $this->markTestSkipped('Private configuration');
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName() ?? '';
            $this->assertFalse(str_starts_with($name, 'frontend.storefront.'), $name);
            $this->assertFalse((bool) preg_match('/^(admin|vendor)\.storefront-(products|tags|layout|copy|pages|menu|subscribers)\./', $name), $name);
        }
        foreach (['frontend.home','frontend.products.show','frontend.pages.show','admin.storefront-outreach.index','frontend.reviews.photo'] as $name) $this->assertTrue(Route::has($name), $name);
    }
}
