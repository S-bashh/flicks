<?php
declare(strict_types=1);
namespace App\Services;

use App\Repositories\{InboxRepository, SettingsRepository};

final class PublicFormService
{
    private InboxRepository $repo;

    public function __construct()
    {
        $this->repo = new InboxRepository();
    }

    private static function field(array $p, string $k, int $max): string
    {
        return str_cut(trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) ($p[$k] ?? ''))), $max);
    }

    /** The submitted URL must point at this site; returns it normalised, or null. */
    public static function siteUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 2048 || preg_match('/[\x00-\x20\x7F]/', $url)) { return null; }
        if ($url[0] === '/' && !str_starts_with($url, '//')) { return site_url($url); }
        $p = parse_url($url);
        $mine = strtolower((string) parse_url(site_url(), PHP_URL_HOST));
        $host = strtolower((string) ($p['host'] ?? ''));
        $strip = static fn (string $h) => preg_replace('/^www\./', '', $h);
        if (!$p || !in_array($p['scheme'] ?? '', ['http', 'https'], true) || $host === '' || isset($p['user']) || $strip($host) !== $strip($mine)) { return null; }
        return $url;
    }

    /** @return array{0:array,1:string[]} */
    public function validateContact(array $p): array
    {
        $d = ['name' => self::field($p, 'name', 120), 'email' => strtolower(self::field($p, 'email', 190)), 'subject' => self::field($p, 'subject', 160), 'message' => self::field($p, 'message', 5000)];
        $e = [];
        if (str_len($d['name']) < 2) { $e[] = 'Please enter your name.'; }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) { $e[] = 'Enter a valid email address so we can reply.'; }
        if (str_len($d['subject']) < 3) { $e[] = 'Please add a short subject.'; }
        if (str_len($d['message']) < 10) { $e[] = 'Your message is too short (at least 10 characters).'; }
        return [$d, $e];
    }

    /** @return array{0:array,1:string[]} */
    public function validateRemoval(array $p): array
    {
        $url = self::siteUrl((string) ($p['url'] ?? ''));
        $d = ['name' => self::field($p, 'name', 120), 'email' => strtolower(self::field($p, 'email', 190)), 'organization' => self::field($p, 'organization', 160) ?: null,
              'url' => $url ?? self::field($p, 'url', 2048), 'details' => self::field($p, 'details', 5000), 'signature' => self::field($p, 'signature', 160)];
        $e = [];
        if (str_len($d['name']) < 2) { $e[] = 'Please enter your full name.'; }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) { $e[] = 'Enter a valid email address.'; }
        if ($url === null) { $e[] = 'Enter the address of the FLICKS page concerned (it must be a page on this website).'; }
        if (str_len($d['details']) < 20) { $e[] = 'Please describe the work and why the link should be removed (at least 20 characters).'; }
        if (str_len($d['signature']) < 2) { $e[] = 'Type your full legal name as an electronic signature.'; }
        if (empty($p['statement_good_faith']) || empty($p['statement_accuracy'])) { $e[] = 'Please confirm both statements.'; }
        return [$d, $e];
    }

    /** @return string[] errors (empty on success) */
    public function submitContact(array $p): array
    {
        if ($err = FormGuard::check('contact', $p)) { return [$err]; }
        [$d, $errors] = $this->validateContact($p);
        if ($errors) { return $errors; }
        $ip = FormGuard::ipHash();
        if ($this->repo->recentCount('contact', $ip) >= 5) { return ['You have sent several messages recently. Please try again later.']; }
        $id = $this->repo->addMessage($d, $ip);
        FormGuard::done('contact');
        if ($to = SettingsRepository::get('contact_email')) {
            (new Mailer())->send($to, 'New FLICKS contact message: ' . $d['subject'], "From: {$d['name']} <{$d['email']}>\nMessage #$id\n\n{$d['message']}\n");
        }
        return [];
    }

    /** @return array{0:string[],1:?string} errors, reference */
    public function submitRemoval(array $p): array
    {
        if ($err = FormGuard::check('removal', $p)) { return [[$err], null]; }
        [$d, $errors] = $this->validateRemoval($p);
        if ($errors) { return [$errors, null]; }
        $ip = FormGuard::ipHash();
        if ($this->repo->recentCount('removal', $ip) >= 3) { return [['You have submitted several requests recently. Please wait before sending another.'], null]; }
        $ref = $this->repo->addRemoval($d, $ip);
        FormGuard::done('removal');
        $mail = new Mailer();
        $mail->send($d['email'], "FLICKS removal request $ref received", "We received your content removal request.\nReference: $ref\nPage: {$d['url']}\n\nWe will review it and contact you at this address. Please quote the reference in any correspondence.\n");
        if ($to = SettingsRepository::get('contact_email')) {
            $mail->send($to, "New removal request $ref", "Reference: $ref\nFrom: {$d['name']} <{$d['email']}>\nPage: {$d['url']}\n\nReview it in the admin inbox.\n");
        }
        return [[], $ref];
    }
}
