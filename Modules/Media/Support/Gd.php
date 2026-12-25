<?php

namespace Modules\Media\Support;

/** Image resizing with PHP's GD extension: the fallback when ImageMagick cannot be run (see Magick). */
final class Gd
{
    public static function available(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromstring');
    }

    /** Re-encode $source into $target (same format as its extension), no wider than $maxWidth, honouring phone rotation. */
    public static function resize(string $source, string $target, int $maxWidth, int $quality = 82): bool
    {
        $image = self::load($source);
        if (! $image) {
            return false;
        }
        $image = self::orient($image, $source);
        $width = imagesx($image);
        $height = imagesy($image);
        if ($width > $maxWidth) {
            $image = self::copy($image, 0, 0, $width, $height, $maxWidth, max(1, (int) round($height * $maxWidth / $width)));
        }

        return $image && self::save($image, $target, $quality);
    }

    /** The largest centred square of $source, scaled to $size, written in the format of $target's extension. */
    public static function square(string $source, string $target, int $size, int $quality = 84): bool
    {
        $image = self::load($source);
        if (! $image) {
            return false;
        }
        $image = self::orient($image, $source);
        $side = min(imagesx($image), imagesy($image));
        $square = self::copy($image, intdiv(imagesx($image) - $side, 2), intdiv(imagesy($image) - $side, 2), $side, $side, $size, $size);

        return $square && self::save($square, $target, $quality);
    }

    /** Fill $width × $height with the centred part of $source (a link-preview picture). */
    public static function cover(string $source, string $target, int $width, int $height, int $quality = 80): bool
    {
        $image = self::load($source);
        if (! $image) {
            return false;
        }
        $image = self::orient($image, $source);
        // The part of the source with the frame's shape, centred, scaled to the frame.
        $ratio = max($width / imagesx($image), $height / imagesy($image));
        $sw = min(imagesx($image), (int) round($width / $ratio));
        $sh = min(imagesy($image), (int) round($height / $ratio));
        $frame = self::copy($image, intdiv(imagesx($image) - $sw, 2), intdiv(imagesy($image) - $sh, 2), $sw, $sh, $width, $height);

        return $frame && self::save($frame, $target, $quality);
    }

    /** A resampled copy of one region (imagescale/imagecrop modes differ between GD builds; this call works on all). */
    private static function copy(\GdImage $source, int $sx, int $sy, int $sw, int $sh, int $dw, int $dh): ?\GdImage
    {
        $out = imagecreatetruecolor($dw, $dh);
        if (! $out) {
            return null;
        }
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, (int) imagecolorallocatealpha($out, 255, 255, 255, 127));

        return imagecopyresampled($out, $source, 0, 0, $sx, $sy, $dw, $dh, $sw, $sh) ? $out : null;
    }

    private static function load(string $path): ?\GdImage
    {
        if (! self::available() || ! is_file($path)) {
            return null;
        }
        $info = @getimagesize($path);
        // GD keeps the whole bitmap in memory (about 5 bytes a pixel): refuse what would not fit.
        if (! $info || ! self::fits($info[0], $info[1])) {
            return null;
        }
        $image = @imagecreatefromstring((string) file_get_contents($path));

        return $image instanceof \GdImage ? $image : null;
    }

    private static function fits(int $width, int $height): bool
    {
        $limit = self::bytes((string) ini_get('memory_limit'));

        return $limit < 0 || ($width * $height * 5 + memory_get_usage()) < $limit * 0.8;
    }

    private static function bytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }
        $n = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    private static function orient(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', ''], true)) {
            return $image;
        }
        $exif = @exif_read_data($path);
        $degrees = match ($exif['Orientation'] ?? 1) {
            3 => 180, 6 => -90, 8 => 90, default => 0,
        };

        return $degrees ? (imagerotate($image, $degrees, 0) ?: $image) : $image;
    }

    private static function save(\GdImage $image, string $target, int $quality): bool
    {
        return match (strtolower(pathinfo($target, PATHINFO_EXTENSION))) {
            'png' => (function () use ($image, $target) {
                imagesavealpha($image, true);

                return imagepng($image, $target, 6);
            })(),
            'webp' => function_exists('imagewebp') && imagewebp($image, $target, $quality),
            default => imagejpeg($image, $target, $quality),
        } && is_file($target);
    }
}
