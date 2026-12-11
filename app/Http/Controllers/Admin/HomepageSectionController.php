<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Services\HomepageSections;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class HomepageSectionController extends Controller {
 private function check(Request $r):void {$a=$r->user('admin');abort_unless($a && $a->is_active && $a->hasRole('super_admin'),403);}
 public function index(Request $r,HomepageSections $service){$this->check($r);return view('management.pages.homepage-sections',['sections'=>$service->all()]);}
 public function save(Request $r,string $key){$this->check($r);abort_unless(array_key_exists($key,HomepageSections::DEFAULTS),404);$d=$r->validate(['heading'=>'required|string|max:120','enabled'=>'required|boolean','sort_order'=>'required|integer|min:0|max:100000','item_limit'=>'required|integer|min:1|max:'.($key==='banners'?5:24)]);DB::table('homepage_sections')->upsert([array_merge($d,['section_key'=>$key,'created_at'=>now(),'updated_at'=>now()])],['section_key'],['heading','enabled','sort_order','item_limit','updated_at']);if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Section saved.']); return back()->with('success','Section saved.');}
}
