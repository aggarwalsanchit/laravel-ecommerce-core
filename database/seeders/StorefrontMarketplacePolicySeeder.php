<?php
namespace Database\Seeders;
use App\Models\CmsPage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class StorefrontMarketplacePolicySeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException('Automatic publication is restricted to local/testing. Review and publish policies in the CMS for production.');
        }
        $pages = json_decode(file_get_contents(__DIR__.'/storefront-marketplace-policies.json'), true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($pages) {
            foreach ($pages as $slug => $data) {
                $page = CmsPage::where('slug', $slug)->lockForUpdate()->first();
                $values = ['title'=>$data['title'], 'body'=>$data['body'], 'meta_description'=>$data['title'].' for our multi-seller marketplace.', 'is_published'=>true];
                if (!$page) {
                    CmsPage::create(['slug'=>$slug]+$values);
                } elseif (!$page->is_published && (trim((string)$page->body)==='' || in_array($page->body, $data['known'], true))) {
                    $page->update($values);
                } elseif (!$page->is_published) {
                    // Preserve admin edits and publish only in the explicitly requested demo environment.
                    $page->update(['is_published'=>true]);
                }
                $this->command?->info('Published: '.$slug);
            }
        });
    }
}
