<?php
namespace App\Console\Commands;

use App\Services\StorefrontResponsiveImages as Images;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

final class OptimizeStorefrontImages extends Command
{
    protected $signature = 'storefront:optimize-images {--limit=0 : Maximum new source images to process (0 = all)}';
    protected $description = 'Generate smaller responsive WebP copies of public catalog images without changing originals';

    public function handle(): int
    {
        if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring') || !(imagetypes() & IMG_WEBP)) {
            $this->error('Enable PHP GD with WebP support in the CLI php.ini. No files were changed.');
            return self::FAILURE;
        }
        $disk = Storage::disk('public');
        $limit = max(0, (int)$this->option('limit'));
        $processed = $created = $skipped = $errors = 0;
        foreach (Images::DIRECTORIES as $directory) {
            foreach ($disk->allFiles($directory) as $relative) {
                if (!preg_match('/\.(jpe?g|png|webp)$/iD', $relative) || !($path = Images::original($relative))) continue;
                $prefix = Images::prefix($relative, $path);
                // Marker records an entire successful pass, including images already smaller than WebP.
                if ($disk->exists($prefix.'.done')) continue;
                if ($limit && $processed >= $limit) break 2;
                ++$processed;
                $size = @getimagesize($path);
                if (!$size || $size[0]*$size[1] > 16000000 || filesize($path)>25000000) { ++$skipped; continue; }
                // Avoid changing rotated photos or animated WebP/PNG; originals remain usable.
                if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                    $exif = @exif_read_data($path); if (($exif['Orientation'] ?? 1) != 1) { ++$skipped; continue; }
                } elseif ($size[2] === IMAGETYPE_JPEG && !function_exists('exif_read_data')) { ++$skipped; continue; }
                $bytes = file_get_contents($path);
                if ($bytes === false || ($size[2] === IMAGETYPE_WEBP && str_contains($bytes, 'ANIM')) || ($size[2] === IMAGETYPE_PNG && str_contains($bytes, 'acTL'))) { ++$skipped; continue; }
                $source = @imagecreatefromstring($bytes); unset($bytes);
                if (!$source) { ++$skipped; continue; }
                $failed = false;
                foreach (Images::WIDTHS as $width) {
                    if ($width > $size[0]) continue;
                    $file = $prefix.'-'.$width.'.webp';
                    if ($disk->exists($file)) continue;
                    $height = max(1, (int)round($size[1]*$width/$size[0]));
                    $target = imagecreatetruecolor($width, $height);
                    if (!$target) { $failed = true; break; }
                    imagealphablending($target, false); imagesavealpha($target, true);
                    imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
                    imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);
                    ob_start(); $ok = imagewebp($target, null, 82); $webp = ob_get_clean(); imagedestroy($target);
                    if (!$ok || !$webp) { $failed = true; continue; }
                    if (strlen($webp) < filesize($path)) {
                        // Publish via a temporary sibling + rename so readers never see partial output.
                        $disk->makeDirectory(Images::CACHE);
                        $dest = $disk->path($file); $temp = $dest.'.'.bin2hex(random_bytes(8)).'.tmp';
                        if (file_put_contents($temp, $webp) === strlen($webp) && @rename($temp, $dest)) ++$created;
                        else { @unlink($temp); $failed = true; }
                    }
                }
                imagedestroy($source);
                if ($failed) { ++$errors; $this->warn('Could not finish: '.$relative); }
                else $disk->put($prefix.'.done', '1');
            }
        }
        $this->info("Processed {$processed}; created {$created} WebP copies; skipped {$skipped}; errors {$errors}. Originals unchanged.");
        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
