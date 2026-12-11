<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
class AuditPublicCore extends Command
{
    protected $signature = 'app:audit-public-core';
    protected $description = 'Check public configuration and route boundaries';
    public function handle(): int
    {
        if (config('storefront.enabled')) { $this->error('STOREFRONT_ENABLED must be false.'); return self::FAILURE; }
        $errors = [];
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName() ?? '';
            if (str_starts_with($name,'frontend.storefront.') || preg_match('/^(admin|vendor)\.storefront-(products|tags|layout|copy|pages|menu|subscribers)\./',$name)) $errors[] = $name;
        }
        foreach (['frontend.home','frontend.products.show','frontend.pages.show','admin.storefront-outreach.index','frontend.reviews.photo'] as $name) if (!Route::has($name)) $errors[] = 'Missing '.$name;
        foreach ($errors as $error) $this->error($error);
        if ($errors) return self::FAILURE;
        $this->info('Public route boundary passed. Check Git contents and browser workflows separately.');
        return self::SUCCESS;
    }
}
