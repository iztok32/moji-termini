<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Pomanjšava naložene slike z GD: upošteva usmerjenost iz EXIF in shrani WebP brez metapodatkov
 * (tudi brez lokacije iz telefona).
 */
class ImageResizer
{
    /**
     * @return array{data: string, width: int, height: int}
     */
    public function webp(UploadedFile|GdImage $source, int $maxSide, int $quality = 82): array
    {
        $image = $source instanceof GdImage ? $source : $this->load($source);

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxSide / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagewebp($target, null, $quality);
        $data = (string) ob_get_clean();
        imagedestroy($target);

        return ['data' => $data, 'width' => $newWidth, 'height' => $newHeight];
    }

    public function load(UploadedFile $file): GdImage
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $image instanceof GdImage) {
            throw new RuntimeException('Slike ni mogoče prebrati.');
        }

        return $this->orient($image, $file);
    }

    /** Fotografije iz telefona so pogosto shranjene zasukane z oznako v EXIF. */
    private function orient(GdImage $image, UploadedFile $file): GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated instanceof GdImage ? $rotated : $image;
    }
}
