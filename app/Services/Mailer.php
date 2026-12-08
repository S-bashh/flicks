<?php
declare(strict_types=1);
namespace App\Services;

/** Minimal SMTP client. With no SMTP_HOST configured, messages are written to storage/logs/mail.log (local development). */
final class Mailer
{
    public static function enabled(): bool
    {
        return (bool) config('app.mail.enabled', false);
    }

    public function send(string $to, string $subject, string $body): bool
    {
        $to = self::line($to);
        $subject = self::line($subject);
        if (!self::enabled()) {
            if (config('app.env') === 'production') {
                error_log('mail not sent: SMTP_HOST is not configured');
                return false;
            }
            $entry = '[' . gmdate('c') . "] To: $to | Subject: $subject\n$body\n" . str_repeat('-', 60) . "\n";
            return file_put_contents(dirname(__DIR__, 2) . '/storage/logs/mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
        }
        try {
            $this->smtp($to, $subject, $body);
            return true;
        } catch (\Throwable $e) {
            error_log('mail failed: ' . $e->getMessage());
            return false;
        }
    }

    private static function line(string $s): string
    {
        return trim(str_replace(["\r", "\n", "\0"], '', $s));    // blocks header injection
    }

    private function smtp(string $to, string $subject, string $body): void
    {
        $c = config('app.mail');
        $enc = strtolower($c['encryption']);
        $fp = @stream_socket_client(($enc === 'ssl' ? 'ssl://' : 'tcp://') . $c['host'] . ':' . $c['port'], $en, $es, 10);
        if (!$fp) {
            throw new \RuntimeException("SMTP connect failed: $es");
        }
        stream_set_timeout($fp, 10);
        $read = static function () use ($fp): array {
            $text = '';
            while (($l = fgets($fp, 1024)) !== false) {
                $text .= $l;
                if (strlen($l) < 4 || $l[3] === ' ') { break; }
            }
            return [(int) substr($text, 0, 3), $text];
        };
        $cmd = static function (string $line, int $ok) use ($fp, $read): void {
            fwrite($fp, $line . "\r\n");
            [$code, $text] = $read();
            if ($code !== $ok) { throw new \RuntimeException("SMTP expected $ok got: " . trim($text)); }
        };
        [$code] = $read();
        if ($code !== 220) { throw new \RuntimeException('SMTP greeting failed'); }
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
        $cmd("EHLO $host", 250);
        if ($enc === 'tls') {
            $cmd('STARTTLS', 220);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { throw new \RuntimeException('STARTTLS failed'); }
            $cmd("EHLO $host", 250);
        }
        if ($c['user'] !== '') {
            $cmd('AUTH LOGIN', 334);
            $cmd(base64_encode($c['user']), 334);
            $cmd(base64_encode($c['pass']), 235);
        }
        $from = self::line($c['from']);
        $cmd("MAIL FROM:<$from>", 250);
        $cmd("RCPT TO:<$to>", 250);
        $cmd('DATA', 354);
        $msg = "From: " . config('app.name') . " <$from>\r\nTo: <$to>\r\nSubject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n"
             . "Date: " . date('r') . "\r\nMessage-ID: <" . bin2hex(random_bytes(8)) . "@$host>\r\nMIME-Version: 1.0\r\n"
             . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
             . preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $body));
        $msg = str_replace("\n", "\r\n", str_replace("\r\n", "\n", $msg));
        fwrite($fp, $msg . "\r\n.\r\n");
        [$code, $text] = $read();
        if ($code !== 250) { throw new \RuntimeException('SMTP DATA rejected: ' . trim($text)); }
        $cmd('QUIT', 221);
        fclose($fp);
    }
}
