<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class CmsPageController extends Controller {
 private function authorizeAdmin(Request $request): void {
 $admin=$request->user('admin'); abort_unless($admin && $admin->is_active && $admin->hasRole('super_admin'),403);
 }
 public function index(Request $request) { $this->authorizeAdmin($request); $status=$request->validate(['status'=>'nullable|in:draft,published'])['status'] ?? null; $pages=CmsPage::query()->when($status,fn($q)=>$q->where('is_published',$status==='published'))->latest('id')->paginate(20)->withQueryString(); return view('management.pages.cms-index',compact('pages','status')); }
 public function create(Request $request) { $this->authorizeAdmin($request); return view('management.pages.cms-form',['page'=>new CmsPage]); }
 public function edit(Request $request,int $id) { $this->authorizeAdmin($request); return view('management.pages.cms-form',['page'=>CmsPage::findOrFail($id)]); }
 private function data(Request $request, ?CmsPage $page=null): array {
 $unique=Rule::unique('cms_pages','slug'); if($page) $unique->ignore($page->id);
 return $request->validate(['title'=>'required|string|max:150','slug'=>['required','string','max:150','regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',$unique],'body'=>'required|string|max:50000','meta_description'=>'nullable|string|max:255','is_published'=>'required|boolean']);
 }
 public function store(Request $request) { $this->authorizeAdmin($request); CmsPage::create($this->data($request)); if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Page created.','redirect'=>route('admin.cms-pages.index')]); return redirect()->route('admin.cms-pages.index')->with('success','Page created.'); }
 public function update(Request $request,int $id) { $this->authorizeAdmin($request); $page=CmsPage::findOrFail($id); $page->update($this->data($request,$page)); if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Page updated.']); return redirect()->route('admin.cms-pages.index')->with('success','Page updated.'); }
 public function destroy(Request $request,int $id) { $this->authorizeAdmin($request); $page=CmsPage::findOrFail($id); $page->delete(); if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Page deleted.','redirect'=>route('admin.cms-pages.index')]); return redirect()->route('admin.cms-pages.index')->with('success','Page deleted.'); }
}
