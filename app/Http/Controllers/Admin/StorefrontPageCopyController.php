<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Services\StorefrontPageCopy;
use Illuminate\Http\Request;

class StorefrontPageCopyController extends Controller
{
    private function authorizeAdmin(Request $request): void {
        $admin=$request->user('admin');
        abort_unless($admin?->is_active && $admin->hasRole('super_admin'),403);
    }
    public function index(Request $request,string $page,StorefrontPageCopy $copy) {
        $this->authorizeAdmin($request);
        abort_unless(isset(StorefrontPageCopy::PAGES[$page]),404);
        $pages=StorefrontPageCopy::PAGES;
        $installed=$copy->installed();$available=$copy->available();
        $fields=$installed?$copy->fields($page):[];
        $values=$installed?$copy->values($page):[];
        $groups=[];foreach ($fields as $key=>$field) $groups[$field['group']][$key]=$field;
        return view('management.pages.storefront-page-copy',compact('page','pages','installed','available','groups','values'));
    }
    public function save(Request $request,string $page,StorefrontPageCopy $copy) {
        $this->authorizeAdmin($request);
        $data=$request->validate(['copy'=>'required|array|max:150','copy.*'=>'required|string|max:3000']);
        $copy->save($page,$data['copy']);
        if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Page text saved. The original Ochaka design has not been changed.']); return redirect()->route('admin.storefront-copy.index',$page)->with('success','Page text saved. The original Ochaka design has not been changed.');
    }
    public function reset(Request $request,string $page,StorefrontPageCopy $copy) {
        $this->authorizeAdmin($request);
        $request->validate(['confirm_reset'=>'accepted']);
        $copy->reset($page);
        if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Original Ochaka wording restored for this page.']); return redirect()->route('admin.storefront-copy.index',$page)->with('success','Original Ochaka wording restored for this page.');
    }
}
