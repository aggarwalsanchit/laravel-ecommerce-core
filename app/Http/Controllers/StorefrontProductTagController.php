<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\StorefrontProductTags as Tags;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule, ValidationException};

class StorefrontProductTagController extends Controller {
    private function context(bool $write = false): array {
        if (request()->routeIs('admin.*')) {
            $u=auth('admin')->user();
            abort_unless($u?->is_active && $u->can('view_all_products') && (!$write || $u->can('edit_all_products')),403);
            return ['admin',null,$u->can('edit_all_products')];
        }
        $u=auth('vendor')->user();
        abort_unless($u?->is_active && $u->shop?->isVerified() && $u->can('view_products') && (!$write || $u->can('edit_products')),403);
        return ['vendor',(int)$u->shop_id,$u->can('edit_products')];
    }
    public function index(Request $request, Tags $tags) {
        [$panel,$shop,$canWrite]=$this->context();
        $available=$tags->available();
        $search=$request->validate(['q'=>'nullable|string|max:100'])['q']??'';
        $rows=$available?DB::table(Tags::TABLE.' as t')->leftJoin('shops as s','s.id','=','t.shop_id')->leftJoin('products as p','p.id','=','t.product_id')
            ->select('t.*','s.shop_name','p.name as product_name')->when($shop!==null,fn($q)=>$q->where(fn($q)=>$q->whereNull('t.shop_id')->orWhere('t.shop_id',$shop)))
            ->when($search!=='',fn($q)=>$q->where('t.name','like','%'.$search.'%'))->orderBy('t.sort_order')->orderBy('t.id')->paginate(25)->withQueryString():null;
        return view('management.pages.storefront-product-tags',compact('panel','shop','canWrite','available','search','rows'));
    }
    private function data(Request $request): array {
        $d=$request->validate(['name'=>'required|string|max:30','background_color'=>['required','regex:/^#[0-9a-fA-F]{6}$/D'],'text_color'=>['required','regex:/^#[0-9a-fA-F]{6}$/D'],'sort_order'=>'required|integer|min:0|max:65535','is_active'=>'required|boolean']);
        $d['name']=Str::squish($d['name']);
        $d['name_key']=Str::lower($d['name']);
        if ($d['name']==='' || !preg_match('/[\p{L}\p{N}]/u',$d['name'])) throw ValidationException::withMessages(['name'=>'Enter a tag name.']);
        if (preg_replace('/[^\p{L}\p{N}]/u','',$d['name_key'])==='flashsale') throw ValidationException::withMessages(['name'=>'Flash Sale is reserved for a valid active countdown.']);
        $d['background_color']=strtoupper($d['background_color']);$d['text_color']=strtoupper($d['text_color']);
        return $d;
    }
    private function insert(Request $request, ?int $shop, ?int $product): void {
        $d=$this->data($request);
        $scope=$product?'product:'.$product:($shop?'shop:'.$shop:'global');
        $request->merge(['tag_name_key'=>$d['name_key']]);
        $request->validate(['tag_name_key'=>[Rule::unique(Tags::TABLE,'name_key')->where('scope_key',$scope)]]);
        try { DB::table(Tags::TABLE)->insert($d+['shop_id'=>$shop,'product_id'=>$product,'scope_key'=>$scope,'created_at'=>now(),'updated_at'=>now()]); }
        catch (\Illuminate\Database\UniqueConstraintViolationException $e) { throw ValidationException::withMessages(['name'=>'A tag with this name already exists in this library.']); }
    }
    public function store(Request $request, Tags $tags) {
        [$panel,$shop]=$this->context(true);abort_unless($tags->available(),409,'Run the product tags migration first.');
        $this->insert($request,$shop,null);
        return back()->with('success','Product tag created.');
    }
    public function storeForProduct(Request $request, int $id, Tags $tags) {
        [$panel,$shop]=$this->context(true);abort_unless($tags->available(),409,'Run the product tags migration first.');
        $product=Product::query()->when($shop!==null,fn($q)=>$q->where('shop_id',$shop))->findOrFail($id);
        $scope=$request->validate(['tag_scope'=>'required|in:product,shop'])['tag_scope'];
        $this->insert($request,(int)$product->shop_id,$scope==='product'?(int)$product->id:null);
        return redirect()->route($panel.'.storefront-products.edit',$product->id)->with('success','Tag created. Select it below and save the product design to assign it.');
    }
    public function update(Request $request,int $id, Tags $tags) {
        [$panel,$shop]=$this->context(true);abort_unless($tags->available(),409);
        $row=DB::table(Tags::TABLE)->when($shop!==null,fn($q)=>$q->where('shop_id',$shop))->where('id',$id)->first();abort_unless($row,404);
        $d=$this->data($request);$request->merge(['tag_name_key'=>$d['name_key']]);
        $request->validate(['tag_name_key'=>[Rule::unique(Tags::TABLE,'name_key')->where('scope_key',$row->scope_key)->ignore($row->id)]]);
        try { DB::table(Tags::TABLE)->where('id',$row->id)->update($d+['updated_at'=>now()]); }
        catch (\Illuminate\Database\UniqueConstraintViolationException $e) { throw ValidationException::withMessages(['name'=>'A tag with this name already exists in this library.']); }
        return back()->with('success','Product tag updated.');
    }
}
