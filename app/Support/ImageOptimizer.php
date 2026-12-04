<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageOptimizer
{
    /**
     * Resize & compress an uploaded raster image using PHP GD before storing to public disk.
     * Falls back cleanly to raw storage if GD cannot process the image.
     */
    public static function storeOptimized(
        UploadedFile $file,
        string $directory,
        int $maxWidth = 1280,
        int $quality = 80
    ): string {
        $directory = trim($directory, '/');
        $rawPath   = $file->getRealPath();

        if (!$rawPath || !extension_loaded('gd')) {
            return self::storeFallback($file, $directory);
        }

        $bytes = @file_get_contents($rawPath);
        if ($bytes === false) {
            return self::storeFallback($file, $directory);
        }

        $src = @imagecreatefromstring($bytes);
        if (!$src) {
            return self::storeFallback($file, $directory);
        }

        // Fix portrait rotation from smartphone camera EXIF
        $imgInfo = @getimagesizefromstring($bytes);
        $mime = strtolower((string) ($imgInfo['mime'] ?? $file->getClientMimeType()));
        if (str_contains($mime, 'jpeg') || str_contains($mime, 'jpg')) {
            $src = self::fixExifOrientation($src, $rawPath);
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            unset($src);
            return self::storeFallback($file, $directory);
        }

        $targetW = $srcW;
        $targetH = $srcH;
        if ($srcW > $maxWidth) {
            $targetW = $maxWidth;
            $targetH = max(1, (int) round(($srcH / $srcW) * $targetW));
        }

        $dst = imagecreatetruecolor($targetW, $targetH);
        if (!$dst) {
            unset($src);
            return self::storeFallback($file, $directory);
        }

        // Fill white background cleanly for transparent PNG/WebP before JPEG output
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $srcW, $srcH);

        ob_start();
        $ok = imagejpeg($dst, null, $quality);
        $encoded = ob_get_clean();

        unset($src, $dst);

        if (!$ok || !$encoded) {
            return self::storeFallback($file, $directory);
        }

        $targetPath = $directory . '/' . Str::uuid() . '.jpg';
        Storage::disk('public')->put($targetPath, $encoded);

        return $targetPath;
    }

    private static function fixExifOrientation(\GdImage $image, string $path): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $rotated = match ($orientation) {
            3       => @imagerotate($image, 180, 0),
            6       => @imagerotate($image, -90, 0),
            8       => @imagerotate($image, 90, 0),
            default => null,
        };

        return $rotated instanceof \GdImage ? $rotated : $image;
    }

    private static function storeFallback(UploadedFile $file, string $directory): string
    {
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $storedName = Str::uuid() . '.' . $ext;
        return $file->storeAs($directory, $storedName, 'public');
    }
}
