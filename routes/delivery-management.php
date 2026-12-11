<?php
use Illuminate\Support\Facades\Route;
Route::prefix('admin/storefront-outreach')->name('admin.storefront-outreach.')->middleware(['admin.auth','throttle:30,1'])->group(function(){
 $controller=\App\Http\Controllers\Admin\StorefrontOutreachController::class;
 Route::get('/',[$controller,'index'])->name('index');
 if (config('storefront.enabled')) {
  Route::post('/campaign',[$controller,'campaign'])->name('campaign');
  Route::post('/campaign/{campaign}/cancel',[$controller,'cancel'])->whereNumber('campaign')->name('cancel');
 }
 Route::post('/vendor-delivery',[$controller,'vendorDelivery'])->name('vendor-delivery');
 Route::post('/rule',[$controller,'rule'])->name('rule');
 Route::delete('/rule/{rule}',[$controller,'deleteRule'])->whereNumber('rule')->name('delete-rule');
});
