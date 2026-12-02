<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
class RequestAudit {
 public function handle(Request $request, Closure $next): Response {
 $panel = $request->is('admin','admin/*') ? 'admin' : ($request->is('marketplace','marketplace/*') ? 'vendor' : 'web');
 $actor = Auth::guard($panel)->user();
 $request->attributes->set('_audit_panel',$panel);
 $request->attributes->set('_audit_actor',$actor?->getAuthIdentifier());
 $request->attributes->set('_audit_shop',$panel === 'vendor' ? $actor?->shop_id : null);
 $response = $next($request);
 if (!$actor && ($actor = Auth::guard($panel)->user())) {
 $request->attributes->set('_audit_actor',$actor->getAuthIdentifier());
 $request->attributes->set('_audit_shop',$panel === 'vendor' ? $actor->shop_id : null);
 }
 return $response;
 }
 public function terminate(Request $request, Response $response): void {
 $panel=$request->attributes->get('_audit_panel'); $route=$request->route()?->getName();
 if (!$panel || !$route) return;
 $status=$response->getStatusCode();
 try { DB::table('request_audit_events')->insert([
 'panel'=>$panel,'actor_id'=>$request->attributes->get('_audit_actor'),'shop_id'=>$request->attributes->get('_audit_shop'),
 'route_name'=>substr($route,0,190),'method'=>$request->method(),'status'=>$status,
 'event_type'=>in_array($status,[401,403,419,429])?'security_response':($request->isMethodSafe()?'read':'write_request'),'created_at'=>now()]);
 } catch (\Throwable $e) { Log::warning('Request audit write failed'); }
 }
}
