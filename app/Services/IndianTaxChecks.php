<?php
namespace App\Services;

use App\Models\Vendor\ShopTaxInfo;
use Illuminate\Validation\ValidationException;

final class IndianTaxChecks
{
    public const HOLDERS = ['A'=>'Association of persons','B'=>'Body of individuals','C'=>'Company','F'=>'Firm / LLP','G'=>'Government','H'=>'Hindu undivided family','J'=>'Artificial juridical person','L'=>'Local authority','P'=>'Individual','T'=>'Trust'];

    public static function normalize(mixed $value): mixed
    {
        return is_string($value) ? strtoupper(trim($value)) : $value;
    }

    public static function gstChecksum(string $gst): bool
    {
        $alphabet = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        if (!preg_match('/^[0-9]{2}[A-Z]{3}[ABCFGHLJPT][A-Z][0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/D', $gst)) return false;
        if (!in_array(substr($gst, 0, 2), array_merge(array_map(fn($n) => sprintf('%02d', $n), range(1, 38)), ['97']), true)) return false;
        $sum = 0;
        for ($i = 0; $i < 14; $i++) {
            $n = strpos($alphabet, $gst[$i]) * ($i % 2 ? 2 : 1);
            $sum += intdiv($n, 36) + $n % 36;
        }
        return $gst[14] === $alphabet[(36 - $sum % 36) % 36];
    }

    public static function inspect(array $data, int $shopId): array
    {
        $pan = self::normalize($data['pan_number'] ?? '');
        $gst = self::normalize($data['gst_number'] ?? '') ?? '';
        $errors = [];
        $valid = is_string($pan) && preg_match('/^[A-Z]{3}[ABCFGHLJPT][A-Z][0-9]{4}[A-Z]$/D', $pan);
        if (!$valid) $errors['pan_number'] = 'Enter a valid 10-character PAN.';
        elseif (ShopTaxInfo::where('shop_id', '!=', $shopId)->where('pan_number', $pan)->exists()) $errors['pan_number'] = 'This PAN cannot be registered again. Contact support if you operate multiple shops.';
        if ($gst !== '') {
            if (!is_string($gst) || !self::gstChecksum($gst)) $errors['gst_number'] = 'Enter a valid standard PAN-based GSTIN, including its checksum.';
            elseif (!$valid || substr($gst, 2, 10) !== $pan) $errors['gst_number'] = 'GSTIN must contain the same PAN number.';
            elseif (ShopTaxInfo::where('shop_id', '!=', $shopId)->where('gst_number', $gst)->exists()) $errors['gst_number'] = 'This GSTIN cannot be registered again. Contact support.';
        }
        if (array_key_exists('gst_type', $data)) {
            $type = $data['gst_type'];
            if ($gst !== '' && !in_array($type, ['regular','composition','casual'], true)) $errors['gst_type'] = 'Select the GST registration type.';
            if ($gst === '' && in_array($type, ['regular','composition','casual'], true)) $errors['gst_number'] = 'GSTIN is required for a registered taxpayer.';
            if ($gst !== '' && empty($data['gst_registration_date'])) $errors['gst_registration_date'] = 'Enter the GST registration date.';
        }
        return ['errors'=>$errors, 'holder_type'=>$valid ? self::HOLDERS[$pan[3]] : null, 'format_valid'=>(bool)$valid];
    }

    public static function enforce(array $data, int $shopId): void
    {
        $result = self::inspect($data, $shopId);
        if ($result['errors']) throw ValidationException::withMessages($result['errors']);
    }
}
