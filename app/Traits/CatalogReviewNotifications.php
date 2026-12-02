<?php
namespace App\Traits;
use App\Services\BusinessAlerts;
trait CatalogReviewNotifications
{
    protected static function bootCatalogReviewNotifications(): void
    {
        static::created(function ($row) {
            if ($row->status === 'pending') app(BusinessAlerts::class)->catalogReview($row->catalogReviewKind(), (int)$row->id, (int)$row->vendor_id);
        });
        static::updated(function ($row) {
            if ($row->wasChanged('status') && in_array($row->status, ['approved','rejected'], true)) {
                app(BusinessAlerts::class)->catalogDecision((int)$row->vendor_id, $row->catalogReviewKind(), (int)$row->id, $row->status);
            }
        });
    }
    private function catalogReviewKind(): string
    {
        return match (class_basename($this)) {
            'SizeRequest' => 'sizes', 'ColorRequest' => 'colors', 'BrandRequest' => 'brands', 'CategoryRequest' => 'categories',
        };
    }
}
