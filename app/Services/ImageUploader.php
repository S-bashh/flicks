<?php
declare(strict_types=1);
namespace App\Services;

/** Validates, re-encodes (GD) and stores uploaded posters/backdrops under public/uploads with random names. */
final class ImageUploader
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const WIDTH = ['poster' => 600, 'backdrop' => 1600];

    public static function isLocalPath(?string $p): bool
    {
        return is_string($p) && (bool) preg_match('#^uploads/(poster|backdrop)s/[a-f0-9]{32}\.(webp|jpg|png)$#', $p);
    }

    /** @throws \RuntimeException with a user-facing message */
    public static function store(array $file, string $kind): string
    {
        $kind = isset(self::WIDTH[$kind]) ? $kind : 'poster';
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException(($file['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($file['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE ? 'The image is too large (max 5 MB).' : 'The image could not be uploaded.');
        }
        if (!is_uploaded_file($file['tmp_name']) || $file['size'] > self::MAX_BYTES || $file['size'] < 100) {
            throw new \RuntimeException('The image must be between 100 bytes and 5 MB.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $info = @getimagesize($file['tmp_name']);
        if (!isset(self::MIME[$mime]) || !$info || $info[0] < 50 || $info[1] < 50 || $info[0] > 8000 || $info[1] > 8000) {
            throw new \RuntimeException('Upload a JPEG, PNG or WebP image (50–8000 px per side).');
        }
        $dir = dirname(__DIR__, 2) . '/public/uploads/' . $kind . 's';
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            throw new \RuntimeException('The upload folder is not writable.');
        }
        $name = bin2hex(random_bytes(16));

        if (function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
            if (!$img) {
                throw new \RuntimeException('That image file is corrupt or unsupported.');
            }
            $max = self::WIDTH[$kind];
            if (imagesx($img) > $max) {
                $img = imagescale($img, $max, -1, IMG_BICUBIC) ?: $img;
            }
            $ext = function_exists('imagewebp') ? 'webp' : 'jpg';
            $dest = "$dir/$name.$ext";
            $ok = $ext === 'webp' ? imagewebp($img, $dest, 82) : imagejpeg($img, $dest, 85);   // re-encoding strips metadata and any appended payload
            imagedestroy($img);
            if (!$ok) {
                throw new \RuntimeException('The image could not be saved.');
            }
        } else {
            $ext = self::MIME[$mime];
            if (!move_uploaded_file($file['tmp_name'], "$dir/$name.$ext")) {
                throw new \RuntimeException('The image could not be saved.');
            }
        }
        @chmod("$dir/$name.$ext", 0644);
        return "uploads/{$kind}s/$name.$ext";
    }

    public static function deleteLocal(?string $path): void
    {
        if (self::isLocalPath($path)) {            // strict pattern = no traversal
            @unlink(dirname(__DIR__, 2) . '/public/' . $path);
        }
    }
}
