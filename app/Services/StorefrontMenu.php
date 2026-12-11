<?php
namespace App\Services;
use App\Models\{Category,CmsPage};
use Illuminate\Support\Facades\{DB,Schema};

final class StorefrontMenu
{
    public static function instance(): self {
        $request=request();
        if (!$request->attributes->has(self::class)) $request->attributes->set(self::class,new self());
        return $request->attributes->get(self::class);
    }
    private ?array $defaultConfig = null;
    private ?array $saved = null;
    private ?array $links = null;
    public function config(): array {
        if ($this->saved !== null) return $this->saved;
        $json = Schema::hasTable('storefront_menu_settings') ? DB::table('storefront_menu_settings')->where('id',1)->value('configuration') : null;
        return $this->saved = (json_decode($json ?? '',true) ?: []);
    }
    public function links(): array {
        if ($this->links !== null) return $this->links;
        $links = [];
        foreach (['home'=>['Storefront','frontend.storefront.home'],'shop'=>['Shop','frontend.products.index'],'track'=>['Track order','frontend.guest.orders'],'faq'=>['FAQs','frontend.faqs'],'account'=>['My Account','frontend.account'],'cart'=>['My Cart','frontend.cart.index'],'wishlist'=>['Wishlist','frontend.wishlist'],'login'=>['Login','frontend.login'],'register'=>['Register','frontend.register']] as $key=>[$label,$route]) {
            if (\Illuminate\Support\Facades\Route::has($route) || \Illuminate\Support\Facades\Route::has(str_replace('frontend.','frontend.storefront.',$route))) $links[$key]=['label'=>$label,'url'=>StorefrontPages::route($route)];
        }
        foreach (Category::active()->orderBy('name')->get(['id','name']) as $c) $links['category:'.$c->id]=['label'=>$c->name,'url'=>StorefrontPages::route('frontend.products.index',['category'=>$c->id])];
        foreach (CmsPage::where('is_published',true)->get(['slug','title']) as $p) $links['page:'.$p->slug]=['label'=>$p->title,'url'=>route('frontend.storefront.pages.show',$p->slug)];
        foreach (app(StorefrontFooter::class)->data(\App\Models\WebsiteSetting::current())['sfFooterLinks'] as $label=>$url) {
            if ($label !== html_entity_decode($label, ENT_QUOTES, 'UTF-8')) continue;
            $links['footer:'.$label]=['label'=>$label,'url'=>$url];
        }
        return $this->links=$links;
    }
    public function categoryChoices(): array {
        $tree=Category::active()->orderBy('name')->get(['id','name','parent_id'])->keyBy('id');
        return $tree->mapWithKeys(function($category) use ($tree) {
            $names=[$category->name]; $parent=$category->parent_id; $seen=[(int)$category->id];
            while ($parent && isset($tree[$parent]) && !in_array((int)$parent,$seen,true)) {
                $seen[]=(int)$parent; $ancestor=$tree[$parent]; array_unshift($names,$ancestor->name); $parent=$ancestor->parent_id;
            }
            return [(int)$category->id=>['label'=>implode(' / ',$names),'level'=>count($names)]];
        })->all();
    }
    public function shopBanner(): array {
        $defaults=['enabled'=>true,'image'=>'','heading'=>'Fall winter collection','subtitle'=>'Explore our collection','button'=>'Shop now','url'=>''];
        $raw=$this->config()['shop_banner']??[];
        return array_replace($defaults,array_intersect_key(is_array($raw)?$raw:[],$defaults));
    }
    public function shopCategories(): array {
        $raw=$this->config()['shop_categories'] ?? [];
        return ['mode'=>in_array($raw['mode']??'', ['root','level','all','selected'],true)?$raw['mode']:'root',
            'level'=>max(1,min(20,(int)($raw['level']??1))),
            'ids'=>array_values(array_unique(array_map('intval',(array)($raw['ids']??[]))))];
    }
    public function defaults(): array {
        if ($this->defaultConfig !== null) return $this->defaultConfig;
        $keys=Category::inMenu()->whereNull('parent_id')->orderBy('name')->pluck('id')->map(fn($id)=>'category:'.$id)->all();
        return $this->defaultConfig = ['top'=>[
            ['label'=>'Storefront','destination'=>'home','type'=>'link','groups'=>[]],
            ['label'=>'Shop','destination'=>'shop','type'=>'link','groups'=>[]],
            ['label'=>'Categories','destination'=>'shop','type'=>'dropdown','groups'=>[['title'=>'Categories','links'=>$keys]]],
            ['label'=>'About us','destination'=>'page:about-us','type'=>'link','groups'=>[]],
            ['label'=>'Contact','destination'=>'page:contact-us','type'=>'link','groups'=>[]],
            ['label'=>'Track order','destination'=>'track','type'=>'link','groups'=>[]],
            ['label'=>'FAQs','destination'=>'faq','type'=>'link','groups'=>[]]],
            'footer_custom'=>false,'footer'=>[['title'=>'Shopping','links'=>['shop','track','page:shipping-policy','page:terms-and-conditions','wishlist']],['title'=>'Information','links'=>['page:about-us','page:privacy-policy','faq','page:return-refund-policy']],['title'=>'Customer care','links'=>['login','register','faq']]]];
    }
    public function footerContent(): array {
        return $this->config()['footer_content'] ?? [];
    }
    public function footerLink(mixed $entry): ?array {
        if (is_string($entry)) return $this->links()[$entry] ?? null;
        if (!is_array($entry)) return null;
        $url=$entry['url'] ?? '';
        if (!self::validFooterUrl($url)) return null;
        return ['label'=>$entry['label'] ?? '', 'url'=>$url];
    }
    public static function validFooterUrl(mixed $url): bool {
        if (!is_string($url) || (preg_match('/[\x00-\x20\x7f]/', $url) || str_contains($url, chr(92)))) return false;
        if (str_starts_with($url,'/') && !str_starts_with($url,'//')) return true;
        return StorefrontFooter::socialUrl($url)!==null;
    }
    public function menu(): array {
        $menu=array_replace($this->defaults(),$this->config());
        $menu['shop_categories']=$this->shopCategories();
        $menu['shop_banner']=$this->shopBanner();
        $menu['mega_recent_products']=(bool)($this->config()['mega_recent_products']??false);
        $menu['footer_content']=$this->footerContent();
        $menu['footer_bottom']=$this->config()['footer_bottom'] ?? ['title'=>'','links'=>['footer:Help & FAQs','footer:Factory']];
        if (empty($menu['footer_custom'])) {
            $menu['footer']=[['title'=>'Shopping','links'=>array_map(fn($v)=>'footer:'.$v,['Shipping','Shop by Brand','Track order','Terms & Conditions','Size Guide','My Wishlist'])],['title'=>'Information','links'=>array_map(fn($v)=>'footer:'.$v,['About Us','Privacy Policy','Help Center','News & Blog','Refunds','Careers'])],['title'=>'Customer care','links'=>array_map(fn($v)=>'footer:'.$v,['Login','Register','FAQs'])]];
        }
        return $menu;
    }
}
