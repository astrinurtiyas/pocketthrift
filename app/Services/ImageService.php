<?php

namespace App\Services;

class ImageService
{
    public const MAX_LONG_SIDE = 1200;

    /**
     * Resize an uploaded JPG, PNG, or WEBP image in-place so its longest edge is <= $maxLongSide px.
     * Preserves aspect ratio and alpha transparency for PNG/WEBP.
     */
    public function resizeToMaxLongSide(string $filePath, int $maxLongSide = self::MAX_LONG_SIDE): bool
    {
        if (! is_file($filePath) || ! extension_loaded('gd')) {
            return false;
        }

        $info = @getimagesize($filePath);
        if (! is_array($info) || empty($info[0]) || empty($info[1])) {
            return false;
        }

        $width  = (int) $info[0];
        $height = (int) $info[1];
        $mime   = (string) ($info['mime'] ?? '');

        if ($width <= $maxLongSide && $height <= $maxLongSide) {
            return true;
        }

        $scale     = $maxLongSide / max($width, $height);
        $newWidth  = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($filePath),
            'image/png'  => @imagecreatefrompng($filePath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($filePath) : false,
            default      => false,
        };

        if (! $src) {
            return false;
        }

        $dst = imagecreatetruecolor($newWidth, $newHeight);
        if (! $dst) {
            imagedestroy($src);

            return false;
        }

        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $newWidth, $newHeight, $transparent);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        $saved = match ($mime) {
            'image/jpeg' => @imagejpeg($dst, $filePath, 85),
            'image/png'  => @imagepng($dst, $filePath, 6),
            'image/webp' => function_exists('imagewebp') ? @imagewebp($dst, $filePath, 85) : false,
            default      => false,
        };

        imagedestroy($src);
        imagedestroy($dst);

        return (bool) $saved;
    }
}
