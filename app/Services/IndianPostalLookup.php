<?php
namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class IndianPostalLookup
{
    public function lookup(string $pin): array
    {
        if (!preg_match('/^[1-9][0-9]{5}$/D', $pin)) return ['status'=>'invalid'];
        $key = 'vendor-india-pin-v2:'.$pin;
        try {
            if ($cached = Cache::get($key)) return $cached;
            $local = storage_path('app/private/india-pincodes.csv');
            if (is_readable($local) && ($file = fopen($local, 'r'))) {
                try { $result = $this->csvLookup($file, $pin, 'local_directory'); } finally { fclose($file); }
                if ($result) { Cache::put($key, $result, now()->addDay()); return $result; }
            }
            $response = Http::acceptJson()->connectTimeout(3)->timeout(6)->get('https://api.postalpincode.in/pincode/'.$pin);
            if (!$response->successful()) return $this->fallback($pin, $key);
            $record = $response->json('0');
            if (!is_array($record)) return $this->fallback($pin, $key);
            if (strcasecmp((string)($record['Status'] ?? ''), 'Error') === 0 && stripos((string)($record['Message'] ?? ''), 'No records found') !== false) {
                $result = ['status'=>'invalid']; Cache::put($key, $result, now()->addHour()); return $result;
            }
            if (strcasecmp((string)($record['Status'] ?? ''), 'Success') !== 0 || !is_array($record['PostOffice'] ?? null)) return $this->fallback($pin, $key);
            $offices = array_values(array_filter($record['PostOffice'], fn($o)=>is_array($o) && !empty($o['State']) && !empty($o['District'])));
            if (!$offices) return $this->fallback($pin, $key);
            $result = ['status'=>'valid','states'=>array_values(array_unique(array_column($offices,'State'))),'districts'=>array_values(array_unique(array_column($offices,'District'))),'offices'=>array_values(array_unique(array_column($offices,'Name')))];
            Cache::put($key,$result,now()->addDay()); return $result;
        } catch (\Throwable $e) { return $this->fallback($pin, $key); }
    }
    private function fallback(string $pin, string $key): array
    {
        try {
            // Public IndiaPost/pin directory snapshot; absence is NOT proof of invalidity.
            $response = Http::connectTimeout(3)->timeout(5)->get('https://raw.githubusercontent.com/IndiaPost/pin/master/api/v01/csv/'.$pin.'.csv');
            if ($response->successful() && strlen($response->body()) < 1024*1024) {
                $file = fopen('php://temp', 'w+');
                try {
                    fwrite($file, $response->body()); rewind($file);
                    $result = $this->csvLookup($file, $pin, 'postal_snapshot');
                } finally { fclose($file); }
                if ($result) { Cache::put($key, $result, now()->addDay()); return $result; }
            }
        } catch (\Throwable $e) { /* Do not turn a connection error into invalid PIN. */ }
        return ['status'=>'unavailable'];
    }

    private function csvLookup($file, string $pin, string $source): ?array
    {
        $head = fgetcsv($file, 0, ',', '"', '');
        if (!is_array($head)) return null;
        $head = array_map(fn($v)=>preg_replace('/[^a-z0-9]/', '', strtolower((string)$v)), $head);
        $index = function(array $names) use ($head) { foreach ($names as $name) { $i = array_search($name, $head, true); if ($i !== false) return $i; } return null; };
        $p = $index(['pincode','pin']); $s = $index(['statename','state']); $d = $index(['districtname','district']); $o = $index(['officename','postofficename','office']);
        if (in_array(null, [$p,$s,$d,$o], true)) return null;
        $states=[]; $districts=[]; $offices=[];
        while (($row = fgetcsv($file, 0, ',', '"', '')) !== false) {
            if (trim((string)($row[$p]??'')) !== $pin) continue;
            $state=trim((string)($row[$s]??'')); $district=trim((string)($row[$d]??'')); $office=trim((string)($row[$o]??''));
            if ($state==='' || $district==='') continue;
            $states[]=$state; $districts[]=$district; if ($office!=='') $offices[]=$office;
        }
        if (!$states) return null;
        return ['status'=>'valid','states'=>array_values(array_unique($states)),'districts'=>array_values(array_unique($districts)),'offices'=>array_values(array_unique($offices)),'source'=>$source];
    }
    public static function normalize(string $name): string
    {
        $name = preg_replace('/[^a-z0-9]/i','',strtolower($name));
        return match($name) { 'orissa'=>'odisha', 'uttaranchal'=>'uttarakhand', 'pondicherry'=>'puducherry', 'nctofdelhi','newdelhi'=>'delhi', default=>$name };
    }
}
