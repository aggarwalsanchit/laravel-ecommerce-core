<?php
namespace App\Console\Commands;
use App\Models\Product;
use App\Services\ProductSeoSlug;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NormalizeProductSlugs extends Command
{
    protected $signature = 'products:normalize-slugs {--apply : Save changes; otherwise preview only}';
    protected $description = 'Generate product-name URLs and preserve previous slugs';
    public function handle(): int
    {
        Product::query()->chunkById(100, function ($products) {
            foreach ($products as $item) {
                DB::transaction(function () use ($item) {
                    $product = Product::whereKey($item->id)->lockForUpdate()->first();
                    if (!$product) return;
                    $slug = ProductSeoSlug::unique($product->name, $product->id);
                    if ($slug === $product->slug) return;
                    $this->line($product->slug.' -> '.$slug);
                    if ($this->option('apply')) {
                        $product->slug = $slug;
                        $product->save();
                    }
                });
            }
        });
        if (!$this->option('apply')) $this->warn('Preview only; suffixes may differ when applied. Run with --apply to save.');
        return self::SUCCESS;
    }
}
