<?php
namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

final class VendorRegistrationChecks
{
    public static function bankErrors(array $data): array
    {
        $errors = [];
        $number = (string) ($data['account_number'] ?? '');
        $ifsc = (string) ($data['ifsc_code'] ?? '');
        if (!preg_match('/^[0-9]{6,20}$/D', $number) || preg_match('/^0+$/D', $number)) $errors['account_number'] = 'Enter a numeric bank account number (6–20 digits).';
        if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/D', $ifsc)) $errors['ifsc_code'] = 'Enter a valid 11-character IFSC code.';
        $upi = $data['upi_id'] ?? null;
        if ($upi && !preg_match('/^[a-zA-Z0-9._-]{2,100}@[a-zA-Z0-9.-]{2,64}$/D', $upi)) $errors['upi_id'] = 'Enter a valid UPI ID format.';
        $swift = $data['swift_code'] ?? null;
        if ($swift && !preg_match('/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/D', $swift)) $errors['swift_code'] = 'Enter an 8 or 11 character SWIFT/BIC.';
        return $errors;
    }

    public static function enforceBank(array $data): void
    {
        $errors = self::bankErrors($data);
        if ($errors) throw ValidationException::withMessages($errors);
        // An outage is not evidence that an IFSC is invalid. Ownership remains manual.
        if (self::ifsc($data['ifsc_code'])['status'] === 'not_found') throw ValidationException::withMessages(['ifsc_code'=>'IFSC not found in the bank directory. Check the code or contact support.']);
    }

    public static function ifsc(string $code): array
    {
        if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/D', $code)) return ['status'=>'invalid'];
        $key = 'vendor-ifsc-v1:'.$code;
        if ($cached = Cache::get($key)) return $cached;
        try {
            $response = Http::acceptJson()->connectTimeout(3)->timeout(5)->get('https://ifsc.razorpay.com/'.$code);
            if ($response->status() === 404) return ['status'=>'not_found'];
            $data = $response->json();
            if ($response->successful() && is_array($data) && ($data['IFSC'] ?? '') === $code && !empty($data['BANK']) && !empty($data['BRANCH'])) {
                $result = ['status'=>'found','bank'=>(string)$data['BANK'],'branch'=>(string)$data['BRANCH'],'address'=>(string)($data['ADDRESS'] ?? '')];
                Cache::put($key,$result,now()->addDay());
                return $result;
            }
        } catch (\Throwable) { /* Allow manual review on directory outage. */ }
        return ['status'=>'unavailable'];
    }
}
