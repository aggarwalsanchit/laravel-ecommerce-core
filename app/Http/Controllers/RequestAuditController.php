<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class RequestAuditController extends Controller {
 public function index(Request $request) {
 $admin=$request->routeIs('admin.*'); $actor=auth()->guard($admin?'admin':'vendor')->user();
 abort_unless($actor && $actor->can('view_logs'),403);
 $q=DB::table('request_audit_events');
 if (!$admin) { abort_unless($actor->shop_id && $actor->shop?->account_status==='verified',403); $q->where('panel','vendor')->where('shop_id',$actor->shop_id); if (!$actor->is_owner) $q->where('actor_id',$actor->id); }
 $filters=$request->validate(['event_type'=>'nullable|in:read,write_request,security_response','panel'=>'nullable|in:admin,vendor,web']);
 if (!empty($filters['event_type'])) $q->where('event_type',$filters['event_type']);
 if ($admin && !empty($filters['panel'])) $q->where('panel',$filters['panel']);
 return view('management.pages.request-audit', ['logs'=>$q->orderByDesc('id')->paginate(50)->withQueryString(),'admin'=>$admin]);
 }
}
