<?php
namespace App\Services;

use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;

final class StorefrontPageCopy
{
    public const TABLE = 'storefront_page_copy';
    public const PAGES = ['about'=>'About Us','faq'=>'FAQ','contact'=>'Contact Us'];

    public function installed(): bool { return is_file(resource_path('storefront/page-copy/original.json')); }
    public function available(): bool { return $this->installed() && Schema::hasTable(self::TABLE); }

    public function fields(string $page): array
    {
        abort_unless(isset(self::PAGES[$page]) && $this->installed(),404);
        $data = json_decode(file_get_contents(resource_path('storefront/page-copy/original.json')),true,512,JSON_THROW_ON_ERROR);
        return $data[$page];
    }
    public function values(string $page): array
    {
        $fields = $this->fields($page);
        $values = array_column($fields,'value');
        $values = array_combine(array_keys($fields),$values);
        if (!$this->available()) return $values;
        $row = DB::table(self::TABLE)->where('page',$page)->value('overrides');
        $saved = is_string($row) ? json_decode($row,true) : [];
        foreach ($fields as $key=>$field) {
            if (is_array($saved) && isset($saved[$key]) && is_string($saved[$key]) && self::valid($saved[$key],$field['kind'])) $values[$key]=$saved[$key];
        }
        return $values;
    }
    public static function valid(string $value,string $kind): bool
    {
        if ($kind==='text') return true;
        if (!filter_var($value,FILTER_VALIDATE_URL) || preg_match('/[\x00-\x20\x7f]/',$value)) return false;
        $parts=parse_url($value);
        if (!$parts || strtolower($parts['scheme']??'')!=='https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) return false;
        return $kind==='url' || ($kind==='map' && in_array(strtolower($parts['host']??''),['www.google.com','maps.google.com','www.google.co.in'],true) && ($parts['path']??'')==='/maps/embed');
    }
    public function save(string $page,array $submitted): void
    {
        $fields=$this->fields($page);
        abort_unless($this->available(),409,'Run php artisan migrate first.');
        $overrides=[];
        foreach ($fields as $key=>$field) {
            $value=$submitted[$key]??null;
            if (!is_string($value) || mb_strlen($value)>3000 || trim($value)==='' || !self::valid($value,$field['kind'])) {
                throw ValidationException::withMessages(['copy.'.$key=>$field['group'].' — '.$field['label'].': enter valid text or an allowed HTTPS URL.']);
            }
            if ($value!==$field['value']) $overrides[$key]=$value;
        }
        // Atomic upsert; only page text is stored, never HTML, Blade or CSS.
        DB::table(self::TABLE)->upsert([['page'=>$page,'overrides'=>json_encode($overrides,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),'created_at'=>now(),'updated_at'=>now()]],['page'],['overrides','updated_at']);
    }
    public function reset(string $page): void
    {
        $this->fields($page);
        abort_unless($this->available(),409);
        DB::table(self::TABLE)->where('page',$page)->delete();
    }
    public static function addressLink(string $address): string {return 'https://www.google.com/maps?q='.rawurlencode($address);}
    public static function emailLink(string $email): string {
        // Original provider address is sample copy, not a merchant contact.
        return strtolower($email)!=='themesflat@support.com' && filter_var($email,FILTER_VALIDATE_EMAIL) && !preg_match('/[\r\n]/',$email) ? 'mailto:'.$email : '#';
    }
    public static function phoneLink(string $phone): string {
        if ($phone==='+8(800) 123 4567' || !preg_match('/\A[+0-9() .-]{6,35}\z/D',$phone)) return '#';
        $number=preg_replace('/[^+0-9]/','',$phone);
        return preg_match('/\A\+?[0-9]{6,15}\z/D',$number) ? 'tel:'.$number : '#';
    }
}
