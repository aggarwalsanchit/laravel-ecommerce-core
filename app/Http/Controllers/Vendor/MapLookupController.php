<?php
namespace App\Http\Controllers\Vendor;
use App\Http\Controllers\Controller;
use App\Models\WebsiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Http,Cache,Log};
use Illuminate\Support\Str;
class MapLookupController extends Controller {
 public function lookup(Request $r) {
  $data=$r->validate(['operation'=>'required|in:search,details','query'=>'required_if:operation,search|nullable|string|min:4|max:200','id'=>'required_if:operation,details|nullable|string|max:255']);
  $s=WebsiteSetting::current();$provider=$s?->map_provider;
  abort_unless(in_array($provider,['ola','google'],true),503,'Address search disabled.');
  $key=config('location_maps.'.$provider.'.server');
  $oauth=$provider==='ola' && config('location_maps.ola.client_id') && config('location_maps.ola.client_secret');
  abort_unless($key || $oauth,503,'Address search not configured.');
  $day=now('Asia/Kolkata')->toDateString();
  DB::table('map_lookup_usage')->insertOrIgnore(['day'=>$day,'calls'=>0]);
  $allowed=DB::table('map_lookup_usage')->where('day',$day)->where('calls','<',min(100,max(1,(int)$s->map_daily_limit)))->increment('calls');
  abort_unless($allowed,429,'Daily address search limit reached. Enter the address manually.');
  try {
   $http=Http::timeout(8)->connectTimeout(4)->acceptJson();$search=$data['operation']==='search';
   if($provider==='google') {
    $http=$http->withHeaders(['X-Goog-Api-Key'=>$key,'X-Goog-FieldMask'=>$search?'suggestions.placePrediction.placeId,suggestions.placePrediction.text':'formattedAddress,location,addressComponents']);
    $response=$search?$http->post('https://places.googleapis.com/v1/places:autocomplete',['input'=>$data['query'],'includedRegionCodes'=>['in']]):$http->get('https://places.googleapis.com/v1/places/'.rawurlencode($data['id']));
   } else {
    $http=$http->withHeaders(['X-Request-Id'=>(string)Str::uuid()]);
    $params=$search?['input'=>$data['query']]:['place_id'=>$data['id']];
    if($oauth) {
     $client=config('location_maps.ola.client_id');
     $cacheKey='ola-maps-token:'.hash('sha256',$client.'|'.config('location_maps.ola.client_secret'));
     $token=Cache::get($cacheKey);
     if(!$token) {
      $auth=Http::asForm()->timeout(8)->connectTimeout(4)->post('https://api.olamaps.io/auth/v1/token',['grant_type'=>'client_credentials','scope'=>'openid','client_id'=>$client,'client_secret'=>config('location_maps.ola.client_secret')]);
      $token=$auth->json('access_token');
      if(!$auth->successful() || !is_string($token) || !$token) {
       Log::warning('Ola Maps OAuth rejected',['status'=>$auth->status()]);
       return response()->json(['message'=>'Ola Maps server authentication failed. Contact the administrator.'],502);
      }
      Cache::put($cacheKey,$token,max(1,(int)$auth->json('expires_in',300)-60));
     }
     $http=$http->withToken($token);
    } else {
     $params['api_key']=$key;
     $origin=rtrim((string)config('location_maps.ola.origin'),'/');
     if($origin!=='') $http=$http->withHeaders(['Origin'=>$origin,'Referer'=>$origin.'/']);
    }
    $response=$http->get('https://api.olamaps.io/places/v1/'.($search?'autocomplete':'details'),$params);
    if($oauth && $response->status()===401) Cache::forget($cacheKey);
   }
   if(!$response->successful()) {
    $code=$response->status();
    Log::warning('Address provider request rejected',['provider'=>$provider,'operation'=>$data['operation'],'status'=>$code]);
    $message=match($code){401=>'Address provider rejected server authentication. Contact the administrator.',403=>'Address provider denied access. Check API permissions and allowed origins.',429=>'Address provider quota reached. Try again later or enter your address manually.',default=>'Address provider returned an error (HTTP '.$code.'). Enter your address manually or try again.'};
    return response()->json(['message'=>$message],$code===429?429:502);
   }
   $j=$response->json();
   if($search) {
    $rows=$provider==='google'?array_map(fn($x)=>['id'=>data_get($x,'placePrediction.placeId'),'label'=>data_get($x,'placePrediction.text.text')],$j['suggestions']??[]):array_map(fn($x)=>['id'=>$x['place_id']??null,'label'=>$x['description']??null],$j['predictions']??[]);
    return response()->json(['items'=>array_slice(array_values(array_filter($rows,fn($x)=>is_string($x['id'])&&is_string($x['label']))),0,6)]);
   }
   $p=$provider==='google'?$j:($j['result']??[]);$parts=$p['addressComponents']??$p['address_components']??[];
   $get=function($types)use($parts){foreach($types as $type)foreach($parts as $part)if(in_array($type,$part['types']??[],true))return $part['longText']??$part['long_name']??'';return '';};
   $lat=data_get($p,'location.latitude',data_get($p,'geometry.location.lat'));$lng=data_get($p,'location.longitude',data_get($p,'geometry.location.lng'));
   if(!is_numeric($lat)||!is_numeric($lng)||abs($lat)>90||abs($lng)>180)return response()->json(['message'=>'Location coordinates unavailable.'],502);
   return response()->json(['address'=>$p['formattedAddress']??$p['formatted_address']??'','state'=>$get(['administrative_area_level_1']),'city'=>$get(['locality','postal_town','administrative_area_level_3','administrative_area_level_2']),'postal'=>$get(['postal_code']),'country'=>$get(['country']),'lat'=>$lat,'lng'=>$lng]);
  } catch(\Throwable $e) {Log::warning('Address lookup failed',['provider'=>$provider,'type'=>get_class($e)]);return response()->json(['message'=>'Address lookup could not finish. Try again or enter the address manually.'],502);}
 }
}
