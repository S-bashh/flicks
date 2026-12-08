<?php
declare(strict_types=1);
namespace App\Services;

use App\Repositories\SettingsRepository;

final class LinkAdminService
{
    /** @return array{0:array,1:string[],2:string[]} data, errors, warnings */
    public static function validate(array $p): array
    {
        $errors = $warnings = [];
        $url = trim((string) ($p['url'] ?? ''));
        if ($e = UrlValidator::adminError($url, (string) SettingsRepository::get('link_domain_allowlist', ''))) { $errors[] = $e; }
        elseif (stripos($url, 'http://') === 0) { $warnings[] = 'This link uses http:// (not encrypted). Prefer https:// where the source supports it.'; }

        $res = trim((string) ($p['resolution'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9 .+-]{2,20}$/', $res)) { $errors[] = 'Resolution/quality is required (e.g. 720p, 1080p, 4K).'; }
        $size = trim((string) ($p['file_size'] ?? ''));
        if ($size !== '' && !preg_match('/^[0-9]+(\.[0-9]+)?\s?(KB|MB|GB|TB)$/i', $size)) { $errors[] = 'File size should look like 450 MB or 1.8 GB.'; }
        $fmt = trim((string) ($p['file_format'] ?? ''));
        if ($fmt !== '' && !preg_match('/^[A-Za-z0-9]{2,10}$/', $fmt)) { $errors[] = 'File format should be letters/numbers only (e.g. MKV, MP4).'; }
        $src = trim((string) ($p['source_name'] ?? ''));
        if (str_len($src) < 2 || str_len($src) > 80 || preg_match('/[\x00-\x1F\x7F<>]/', $src)) { $errors[] = 'A source name (2–80 characters) is required.'; }
        if (empty($p['rights_attested'])) { $errors[] = 'Confirm that you are authorised to distribute this content.'; }

        return [[
            'url' => $url, 'resolution' => $res, 'file_size' => $size !== '' ? strtoupper($size) : null,
            'file_format' => $fmt !== '' ? strtoupper($fmt) : null, 'source_name' => $src, 'is_active' => empty($p['is_active']) ? 0 : 1,
        ], $errors, $warnings];
    }
}
