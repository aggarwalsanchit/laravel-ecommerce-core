<?php
namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\IndianPostalLookup;

class PostalCodeController extends Controller
{
    public function show(string $pin, IndianPostalLookup $lookup)
    {
        return response()->json($lookup->lookup($pin))->header('Cache-Control','no-store');
    }
}
