<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;

/** Only labels and validated hex values reach the original Ochaka badge markup. */
final class StorefrontProductTags {
    public const TABLE = 'storefront_product_tags';
    public const LEGACY = [
        'featured'=>['Featured','#8809E3'], 'trending'=>['Trending','#6265FE'],
        'new'=>['New','#499F30'], 'hot'=>['Hot','#EE7F00'],
    ];

    public function available(): bool { return Schema::hasTable(self::TABLE); }
    public function legacyKeys(Product $product, array $settings): array {
        $keys = $settings['card_badges'] ?? null;
        if (!is_array($keys)) $keys = array_keys(array_filter(['featured'=>(bool)$product->is_featured,'new'=>(bool)$product->is_new,'hot'=>(bool)$product->is_bestseller]));
        return array_values(array_intersect(array_keys(self::LEGACY), $keys));
    }
    public function displayMode(array $settings): string { return ($settings['card_tag_display'] ?? 'single') === 'multiple' ? 'multiple' : 'single'; }
    public function visibleToProduct(Product $product, $row): bool {
        return ($row->shop_id === null || (int)$row->shop_id === (int)$product->shop_id)
            && ($row->product_id === null || (int)$row->product_id === (int)$product->id);
    }
    public function options(Product $product) {
        return DB::table(self::TABLE)->where(fn($q)=>$q->whereNull('shop_id')->orWhere('shop_id',$product->shop_id))
            ->where(fn($q)=>$q->whereNull('product_id')->orWhere('product_id',$product->id))->orderBy('sort_order')->orderBy('id')->get();
    }
    public function selectedIds(Product $product, array $settings, $options): array {
        if (is_array($settings['card_tag_ids'] ?? null)) return array_values(array_unique(array_map('intval',$settings['card_tag_ids'])));
        return $options->whereIn('system_key',$this->legacyKeys($product,$settings))->pluck('id')->map(fn($id)=>(int)$id)->all();
    }
    public function validateSelection(Product $product, array $ids): array {
        $ids = array_values(array_unique(array_map('intval',$ids)));
        $allowed = $this->options($product)->pluck('id')->map(fn($id)=>(int)$id)->all();
        if (array_diff($ids,$allowed)) throw ValidationException::withMessages(['card_tag_ids'=>'Choose tags available to this product only.']);
        return $ids;
    }
    public static function hex(string $value, string $fallback): string {
        return preg_match('/^#[0-9a-fA-F]{6}$/D',$value) ? strtoupper($value) : $fallback;
    }
    public function badge($row): array {
        return ['label'=>$row->name,'background'=>self::hex((string)$row->background_color,'#171717'),'text'=>self::hex((string)$row->text_color,'#FFFFFF')];
    }
    /** Fetch selected tags and legacy defaults once for a product-card collection. */
    public function rowsForSettings(iterable $settings) {
        if (!$this->available()) return null;
        $ids=[];
        foreach ($settings as $s) if(is_array($s['card_tag_ids']??null)) foreach($s['card_tag_ids'] as $id) $ids[]=(int)$id;
        return DB::table(self::TABLE)->where('is_active',true)->where(fn($q)=>$q->whereIn('id',array_values(array_unique($ids)))->orWhereIn('system_key',array_keys(self::LEGACY)))
            ->orderBy('sort_order')->orderBy('id')->get();
    }
    public function forProduct(Product $product, array $settings, $rows): array {
        $legacy=$this->legacyKeys($product,$settings);
        if ($rows === null) return array_map(fn($key)=>['label'=>self::LEGACY[$key][0],'background'=>self::LEGACY[$key][1],'text'=>'#FFFFFF'],$legacy);
        $explicit=is_array($settings['card_tag_ids']??null);
        $ids=$explicit?array_map('intval',$settings['card_tag_ids']):[];
        return $rows->filter(fn($row)=>$this->visibleToProduct($product,$row) && ($explicit?in_array((int)$row->id,$ids,true):in_array($row->system_key,$legacy,true)))
            ->map(fn($row)=>$this->badge($row))->values()->all();
    }
}
