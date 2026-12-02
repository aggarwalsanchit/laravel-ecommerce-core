<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\{User,Country,State,Order};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class GuestAddressImportController extends Controller {
 public function store(Request $request){
  $u=$request->user('web');abort_unless($u?->is_active && $u->email_verified_at,403);
  $d=$request->validate(['order_number'=>'required|string|max:100','type'=>'required|in:shipping,billing']);
  DB::transaction(function()use($u,$d){
   $u=User::lockForUpdate()->findOrFail($u->id);abort_unless($u->is_active && $u->email_verified_at,403);
   $order=Order::where('user_id',$u->id)->where('order_number',$d['order_number'])->whereRaw('LOWER(customer_email) = ?',[strtolower(trim($u->email))])->whereExists(function($q)use($u){$q->selectRaw('1')->from('guest_checkout_orders as g')->join('guest_checkouts as b','b.token','=','g.token')->whereColumn('g.order_id','orders.id')->whereNotNull('b.email_verified_at')->where('b.verified_email',strtolower(trim($u->email)));})->firstOrFail();
   $a=$order->addresses()->where('type',$d['type'])->firstOrFail();
   $country=Country::where('name',$a->country)->limit(2)->get();
   if($country->count()!==1)throw \Illuminate\Validation\ValidationException::withMessages(['address'=>'Country could not be matched. Add the address manually.']);
   $state=State::where('country_id',$country->first()->id)->where('name',$a->state)->limit(2)->get();
   if(filled($a->state)&&$state->count()!==1)throw \Illuminate\Validation\ValidationException::withMessages(['address'=>'State could not be matched. Add the address manually.']);
   $fields=$a->only(['first_name','last_name','phone_code','phone','address_line_1','address_line_2','city','postal_code'])+['country_id'=>$country->first()->id,'state_id'=>$state->first()?->id];
   $fields['phone_code']=$fields['phone_code']??null;
   $valid=validator($fields,['first_name'=>'required|string|max:100','last_name'=>'nullable|string|max:100','phone_code'=>'nullable|string|max:20','phone'=>'required|string|max:30','address_line_1'=>'required|string|max:255','address_line_2'=>'nullable|string|max:255','city'=>'required|string|max:100','postal_code'=>'required|string|max:30'])->validate();
   if(!$u->addresses()->where($fields)->exists()){
    abort_if($u->addresses()->count()>=100,422,'Address book is full.');
    $record=$u->addresses()->make($fields+['label'=>'Imported guest '.$d['type']]);$record->is_default=!$u->addresses()->where('is_default',true)->exists();$record->save();
   }
  },3);
  return redirect()->route('frontend.addresses')->with('success','Guest order address saved (or already present).');
 }
}
