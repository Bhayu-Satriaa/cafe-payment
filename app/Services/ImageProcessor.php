<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageProcessor
{
    /**
     * Compress and store an uploaded image, returning the storage path.
     * Output is always JPEG regardless of input format.
     */
    public static function store(UploadedFile $file, string $folder, int $maxDimension = 1024, int $quality = 75): string
    {
        $mime = $file->getMimeType();
        $srcPath = $file->getRealPath();

        $src = match (true) {
            str_contains($mime, 'png')  => imagecreatefrompng($srcPath),
            str_contains($mime, 'gif')  => imagecreatefromgif($srcPath),
            default                     => imagecreatefromjpeg($srcPath),
        };

        if (!$src) {
            // Fallback: store as-is
            $path = $file->store($folder, 'public');
            return $path;
        }

        [$w, $h] = [imagesx($src), imagesy($src)];

        // Flatten transparency (PNG/GIF) against white background
        if (str_contains($mime, 'png') || str_contains($mime, 'gif')) {
            $bg = imagecreatetruecolor($w, $h);
            imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
            imagecopy($bg, $src, 0, 0, 0, 0, $w, $h);
            imagedestroy($src);
            $src = $bg;
        }

        // Scale down if needed, keeping aspect ratio
        if ($w > $maxDimension || $h > $maxDimension) {
            $ratio = min($maxDimension / $w, $maxDimension / $h);
            $nw = (int) round($w * $ratio);
            $nh = (int) round($h * $ratio);
            $dst = imagecreatetruecolor($nw, $nh);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($src);
            $src = $dst;
        }

        $filename = $folder . '/' . Str::random(40) . '.jpg';
        $fullPath = Storage::disk('public')->path($filename);

        // Ensure directory exists
        @mkdir(dirname($fullPath), 0755, true);

        imagejpeg($src, $fullPath, $quality);
        imagedestroy($src);

        return $filename;
    }
}
