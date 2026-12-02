<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Services\ImageCompressionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
class HomepageBannerController extends Controller {
 private function authorizeAdmin(Request $r): void {$a=$r->user('admin');abort_unless($a && $a->is_active && $a->hasRole('super_admin'),403);}
 public function index(Request $r){$this->authorizeAdmin($r);$rows=DB::table('homepage_banners')->orderBy('sort_order')->orderBy('id')->paginate(20);return view('management.pages.banner-index',compact('rows'));}
 public function create(Request $r){$this->authorizeAdmin($r);$banner=(object)['id'=>null,'title'=>'','subtitle'=>'','desktop_image'=>null,'mobile_image'=>null,'alt_text'=>'','button_text'=>'','destination'=>'','is_active'=>0,'sort_order'=>0,'starts_at'=>null,'ends_at'=>null];return view('management.pages.banner-form',compact('banner'));}
 public function edit(Request $r,int $id){$this->authorizeAdmin($r);$banner=DB::table('homepage_banners')->find($id);abort_unless($banner,404);return view('management.pages.banner-form',compact('banner'));}
 public function save(Request $r,?int $id=null){
  $this->authorizeAdmin($r);
  $data=$r->validate(['title'=>'required|string|max:150','subtitle'=>'nullable|string|max:255','alt_text'=>'required|string|max:200','button_text'=>'nullable|required_with:destination|string|max:80','destination'=>['nullable','required_with:button_text','string','max:500',function($attribute,$value,$fail){if(!preg_match('~^/(?!/)[a-zA-Z0-9/_-]*$~D',$value))$fail('Use a local path such as /products.');}],'is_active'=>'required|boolean','sort_order'=>'required|integer|min:0|max:100000','starts_at'=>'nullable|date','ends_at'=>'nullable|date|after:starts_at','desktop_image'=>($id?'nullable':'required').'|image|mimes:jpg,jpeg,png,webp|max:'.\App\Services\MediaSettings::limit(10240).'','mobile_image'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:'.\App\Services\MediaSettings::limit(10240).'']);
  $new=[];$old=[];unset($data['desktop_image'],$data['mobile_image']);
  try {foreach(['desktop_image'=>1920,'mobile_image'=>960] as $field=>$width){if($r->hasFile($field)){$result=app(ImageCompressionService::class)->compress($r->file($field),'homepage-banners',$width);if(!$result['success'])throw ValidationException::withMessages([$field=>$result['error']]);$new[$field]=$result['path'];}}
   DB::transaction(function()use($id,$data,$new,&$old){if($id){$row=DB::table('homepage_banners')->where('id',$id)->lockForUpdate()->first();abort_unless($row,404);foreach($new as $field=>$path)$old[]=$row->$field;DB::table('homepage_banners')->where('id',$id)->update($new+$data+['updated_at'=>now()]);}else DB::table('homepage_banners')->insert($new+$data+['created_at'=>now(),'updated_at'=>now()]);});
  }catch(\Throwable $e){$this->cleanup(array_values($new));throw $e;}
  $this->cleanup($old);return redirect()->route('admin.homepage-banners.index')->with('success','Banner saved.');
 }
 public function destroy(Request $r,int $id){$this->authorizeAdmin($r);$old=DB::transaction(function()use($id){$row=DB::table('homepage_banners')->where('id',$id)->lockForUpdate()->first();abort_unless($row,404);DB::table('homepage_banners')->where('id',$id)->delete();return [$row->desktop_image,$row->mobile_image];});$this->cleanup($old);return back()->with('success','Banner deleted.');}
 private function cleanup(array $paths): void {foreach($paths as $path){if(is_string($path)&&preg_match('~^homepage-banners/[a-f0-9]{40}\.webp$~D',$path)){try{Storage::disk('public')->delete($path);}catch(\Throwable $e){report($e);}}}}
}
