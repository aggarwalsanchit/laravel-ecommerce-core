<?php
// app/Services/ImageCompressionService.php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class ImageCompressionService
{
    protected $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver());
    }

    /**
     * Compress image with intelligent quality
     */
    public function compress($file, $folder = 'images', $maxWidth = 1920, $quality = 85)
    {
        $path = null;
        try {
            $this->validateUpload($file, $folder);
            $image = $this->manager->read($file);

            // Get original size
            $originalSize = $file->getSize();
            $originalWidth = $image->width();
            $originalHeight = $image->height();

            // Calculate optimal dimensions
            $dimensions = $this->calculateOptimalDimensions($originalWidth, $originalHeight, $maxWidth);

            // Resize if needed
            if ($dimensions['width'] < $originalWidth || $dimensions['height'] < $originalHeight) {
                $image->resize($dimensions['width'], $dimensions['height']);
            }

            // Adjust quality based on file size
            $optimalQuality = max(1, min(100, (int) $this->calculateOptimalQuality($originalSize, $quality)));

            // Encode with optimal quality
            $encoded = $image->toWebp(min($optimalQuality, MediaSettings::values()['media_quality']));

            // Generate filename
            $filename = bin2hex(random_bytes(20)) . '.webp';
            $path = $folder . '/' . $filename;

            // Store compressed image
            if (!Storage::disk('public')->put($path, $encoded)) {
                throw new \RuntimeException('Image storage write failed.');
            }

            // Get compressed size
            $compressedSize = Storage::disk('public')->size($path);
            $compressionRatio = round((1 - ($compressedSize / $originalSize)) * 100, 2);

            return [
                'success' => true,
                'path' => $path,
                'filename' => $filename,
                'original_size' => $this->formatBytes($originalSize),
                'compressed_size' => $this->formatBytes($compressedSize),
                'compression_ratio' => $compressionRatio,
                'dimensions' => [
                    'original' => "{$originalWidth}x{$originalHeight}",
                    'compressed' => "{$dimensions['width']}x{$dimensions['height']}"
                ]
            ];
        } catch (\Throwable $e) {
            if ($path !== null) {
                try {
                    Storage::disk('public')->delete($path);
                } catch (\Throwable $cleanupError) {
                    report($cleanupError);
                }
            }
            \Log::warning('Image compression failed', ['exception_type' => get_class($e)]);

            return [
                'success' => false,
                'error' => 'Image could not be processed. Upload a valid JPEG, PNG or WebP image.'
            ];
        }
    }

    /**
     * Calculate optimal dimensions
     */
    protected function calculateOptimalDimensions($width, $height, $maxWidth)
    {
        $limit = max(1, min(MediaSettings::values()['media_dimension'], (int) $maxWidth));
        $scale = min(1, $limit / max($width, $height));
        return ['width' => max(1, (int) round($width * $scale)),
                'height' => max(1, (int) round($height * $scale))];
    }

    /**
     * Calculate optimal quality based on file size
     */
    protected function calculateOptimalQuality($fileSize, $defaultQuality = 85)
    {
        $sizeMB = $fileSize / 1048576;

        if ($sizeMB > 5) {
            return 70; // Very large files
        } elseif ($sizeMB > 2) {
            return 75; // Large files
        } elseif ($sizeMB > 1) {
            return 80; // Medium files
        }

        return $defaultQuality; // Small files
    }

    /**
     * Format bytes to human readable
     */
    protected function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    /**
     * Create WebP version for better compression
     */
    public function createWebP($file, $folder = 'images', $quality = 80)
    {
        $path = null;
        try {
            $this->validateUpload($file, $folder);
            $image = $this->manager->read($file);
            $dimensions = $this->calculateOptimalDimensions($image->width(), $image->height(), 1920);
            $image->resize($dimensions['width'], $dimensions['height']);

            $filename = bin2hex(random_bytes(20)) . '.webp';
            $path = $folder . '/webp/' . $filename;

            $encoded = $image->toWebp(max(1, min(MediaSettings::values()['media_quality'], (int) $quality)));
            if (!Storage::disk('public')->put($path, $encoded)) {
                throw new \RuntimeException('Image storage write failed.');
            }

            return [
                'success' => true,
                'path' => $path,
                'filename' => $filename
            ];
        } catch (\Throwable $e) {
            if ($path !== null) {
                try { Storage::disk('public')->delete($path); } catch (\Throwable $ignored) {}
            }
            return ['success' => false, 'error' => 'Image could not be processed. Upload a valid JPEG, PNG or WebP image.'];
        }
    }

    private function validateUpload($file, $folder): void
    {
        if (!$file instanceof UploadedFile || !$file->isValid() || $file->getSize() < 1 || $file->getSize() > MediaSettings::limit() * 1024) {
            throw new \InvalidArgumentException('Invalid upload.');
        }
        if (!is_string($folder) || !preg_match('~^[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*$~D', $folder)) {
            throw new \InvalidArgumentException('Invalid storage folder.');
        }
        $info = @getimagesize($file->getRealPath());
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] < 1 || $info[1] < 1 || $info[0] > 10000 || $info[1] > 10000
            || $info[0] * $info[1] > 16000000) {
            throw new \InvalidArgumentException('Unsupported image or dimensions.');
        }
    }

    /**
     * Batch compress images
     */
    public function batchCompress($files, $folder = 'images', $maxWidth = 1920, $quality = 85)
    {
        $results = [];

        foreach ($files as $file) {
            $results[] = $this->compress($file, $folder, $maxWidth, $quality);
        }

        return $results;
    }
}
