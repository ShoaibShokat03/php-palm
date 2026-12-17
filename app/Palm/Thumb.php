<?php

namespace Frontend\Palm;

/**
 * On-demand responsive thumbnails.
 *
 * Product and category images are uploaded at up to 1200px but displayed at
 * ~180–320px, so visitors downloaded 3–4x more bytes than needed (PageSpeed
 * "Improve image delivery"). Thumb::src() resizes a local image to a given
 * width once, caches it under public/cache/img/<w>/, and returns the static
 * URL, so every later request is a plain file hit with no PHP involved.
 *
 * Only local files under public/ are processed; anything else (remote URLs,
 * SVG, GIF, unreadable files) is returned unchanged.
 */
class Thumb
{
    private const CACHE_DIR = '/cache/img';
    private const QUALITY = 78;
    private static ?string $publicPath = null;
    private static array $memo = [];

    private static function publicPath(): string
    {
        if (self::$publicPath === null) {
            self::$publicPath = dirname(__DIR__, 2) . '/public';
        }
        return self::$publicPath;
    }

    /** URL of a resized copy (max width $w, aspect preserved), or the original URL. */
    public static function src(string $url, int $w): string
    {
        $key = $url . '|' . $w;
        if (isset(self::$memo[$key])) {
            return self::$memo[$key];
        }
        $out = $url;
        try {
            $out = self::build($url, $w) ?? $url;
        } catch (\Throwable $e) {
            $out = $url;
        }
        return self::$memo[$key] = $out;
    }

    /** srcset string for the given widths (widths larger than the source are skipped). */
    public static function srcset(string $url, array $widths): string
    {
        $parts = [];
        $natural = self::naturalWidth($url);
        foreach ($widths as $w) {
            if ($natural !== null && $w > $natural) {
                continue;
            }
            $src = self::src($url, (int)$w);
            $parts[] = $src . ' ' . (int)$w . 'w';
        }
        if (!$parts) {
            return '';
        }
        return implode(', ', $parts);
    }

    /** Full <img> attribute string with src/srcset/sizes/width/height for a boxed image. */
    public static function attrs(string $url, array $widths, string $sizes, ?int $w = null, ?int $h = null): string
    {
        $widths = array_values(array_unique(array_map('intval', $widths)));
        sort($widths);
        $base = $widths[0] ?? 400;
        $src = self::src($url, $base);
        $set = self::srcset($url, $widths);
        $out = 'src="' . htmlspecialchars($src) . '"';
        if ($set !== '' && str_contains($set, ',')) {
            $out .= ' srcset="' . htmlspecialchars($set) . '" sizes="' . htmlspecialchars($sizes) . '"';
        }
        if ($w && $h) {
            $out .= ' width="' . (int)$w . '" height="' . (int)$h . '"';
        }
        return $out;
    }

    private static function localPath(string $url): ?string
    {
        if ($url === '' || preg_match('#^(https?:)?//#i', $url) || str_starts_with($url, 'data:')) {
            return null;
        }
        $path = (string)parse_url($url, PHP_URL_PATH);
        if ($path === '' || str_contains($path, '..')) {
            return null;
        }
        $file = self::publicPath() . '/' . ltrim($path, '/');
        if (!is_file($file) || !preg_match('/\.(jpe?g|png|webp)$/i', $file)) {
            return null;
        }
        return $file;
    }

    private static function naturalWidth(string $url): ?int
    {
        $file = self::localPath($url);
        if (!$file) {
            return null;
        }
        $size = @getimagesize($file);
        return $size ? (int)$size[0] : null;
    }

    private static function build(string $url, int $w): ?string
    {
        if ($w < 16 || $w > 2000 || !function_exists('imagewebp')) {
            return null;
        }
        $file = self::localPath($url);
        if (!$file) {
            return null;
        }
        $mtime = filemtime($file);
        $hash = substr(md5($file . '|' . $mtime), 0, 16);
        $relDir = self::CACHE_DIR . '/' . $w;
        $rel = $relDir . '/' . $hash . '.webp';
        $abs = self::publicPath() . $rel;
        if (is_file($abs)) {
            return $rel;
        }

        $size = @getimagesize($file);
        if (!$size) {
            return null;
        }
        [$sw, $sh] = $size;
        if ($sw <= $w) {
            return null; // already small enough
        }

        $img = match ($size[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG  => @imagecreatefrompng($file),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file),
            default        => null,
        };
        if (!$img) {
            return null;
        }
        $th = (int)round($sh * $w / $sw);
        $dst = imagecreatetruecolor($w, $th);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefill($dst, 0, 0, $transparent);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $w, $th, $sw, $sh);
        unset($img); // imagedestroy() is a no-op since PHP 8.0 and deprecated in 8.5

        $dir = dirname($abs);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            unset($dst); // imagedestroy() is a no-op since PHP 8.0 and deprecated in 8.5
            return null;
        }
        $ok = @imagewebp($dst, $abs, self::QUALITY);
        unset($dst); // imagedestroy() is a no-op since PHP 8.0 and deprecated in 8.5
        return $ok ? $rel : null;
    }
}
