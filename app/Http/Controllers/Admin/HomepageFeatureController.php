<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Services\HomepageFeatures;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class HomepageFeatureController extends Controller {
 private function check(Request $r,string $kind):void {$a=$r->user('admin');abort_unless($a && $a->is_active && $a->hasRole('super_admin'),403);abort_unless(in_array($kind,HomepageFeatures::KINDS,true),404);}
 public function index(Request $r,string $kind,HomepageFeatures $service){$this->check($r,$kind);$d=$r->validate(['q'=>'nullable|string|max:100']);$name=$kind==='shops'?'shop_name':'name';$q=$service->query($kind);if(!empty($d['q']))$q->where($name,'like','%'.$d['q'].'%');$choices=$q->orderBy($name)->paginate(20)->withQueryString();$rows=DB::table('homepage_features')->where('kind',$kind)->orderBy('sort_order')->orderBy('id')->paginate(24,['*'],'selected_page')->withQueryString();$labels=$service->query($kind)->whereIn('id',$rows->pluck('target_id'))->pluck($name,'id');return view('management.pages.homepage-features',compact('kind','choices','rows','labels','name'));}
 public function save(Request $r,string $kind,HomepageFeatures $service){$this->check($r,$kind);$d=$r->validate(['target_id'=>'required|integer|min:1','sort_order'=>'required|integer|min:0|max:100000']);if(!$service->query($kind)->whereKey($d['target_id'])->exists())throw ValidationException::withMessages(['target_id'=>'Select an eligible item.']);DB::table('homepage_features')->upsert([['kind'=>$kind,'target_id'=>$d['target_id'],'sort_order'=>$d['sort_order'],'created_at'=>now(),'updated_at'=>now()]],['kind','target_id'],['sort_order','updated_at']);if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Featured item saved.']); return back()->with('success','Featured item saved.');}
 public function destroy(Request $r,string $kind,int $id){$this->check($r,$kind);DB::table('homepage_features')->where('kind',$kind)->where('id',$id)->delete();if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Featured item removed.']); return back()->with('success','Featured item removed.');}
}
