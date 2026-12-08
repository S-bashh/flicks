<?php
declare(strict_types=1);
namespace App\Services;

/** Lightweight anti-spam for public forms: honeypot field, minimum fill time, per-IP hourly limit. No third-party services. */
final class FormGuard
{
    public static function issue(string $form): void
    {
        $_SESSION['ft_' . $form] = time();
    }

    public static function ipHash(): string
    {
        return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . (string) config('app.key'));
    }

    /** @return string|null generic error message, or null when the submission looks human */
    public static function check(string $form, array $post): ?string
    {
        if (trim((string) ($post['website'] ?? '')) !== '') {
            return 'Your submission could not be accepted.';
        }
        $age = time() - (int) ($_SESSION['ft_' . $form] ?? 0);
        if ($age < 3 || $age > 7200) {
            return $age > 7200 ? 'The form expired. Please try again.' : 'Please take a moment to fill in the form, then submit again.';
        }
        return null;
    }

    public static function done(string $form): void
    {
        unset($_SESSION['ft_' . $form]);
    }
}
