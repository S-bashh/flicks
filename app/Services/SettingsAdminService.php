<?php
declare(strict_types=1);
namespace App\Services;

final class SettingsAdminService
{
    /** @return array{0:array<string,string>,1:string[]} */
    public static function validate(array $p): array
    {
        $errors = [];
        $tag = trim((string) ($p['site_tagline'] ?? ''));
        if (str_len($tag) > 160 || preg_match('/[\x00-\x1F\x7F]/', $tag)) { $errors[] = 'The tagline can be at most 160 characters.'; }
        $mail = trim((string) ($p['contact_email'] ?? ''));
        if ($mail !== '' && (!filter_var($mail, FILTER_VALIDATE_EMAIL) || strlen($mail) > 190)) { $errors[] = 'Enter a valid contact email address or leave it empty.'; }

        $domains = [];
        foreach (preg_split('/[\s,]+/', (string) ($p['link_domain_allowlist'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $d) {
            $d = strtolower($d);
            if (!preg_match('/^(?!-)[a-z0-9-]{1,63}(\.[a-z0-9-]{1,63})+$/', $d)) { $errors[] = "“{$d}” is not a valid domain name (use example.com, without https://)."; break; }
            $domains[] = $d;
        }
        if (count($domains) > 50) { $errors[] = 'At most 50 approved domains.'; }

        return [[
            'site_tagline' => $tag,
            'contact_email' => $mail,
            'allow_registration' => empty($p['allow_registration']) ? '0' : '1',
            'search_history_enabled' => empty($p['search_history_enabled']) ? '0' : '1',
            'link_domain_allowlist' => implode(', ', array_unique($domains)),
        ], $errors];
    }
}
