<?php
declare(strict_types=1);
namespace App\Services\Tmdb;

/** kind: config | auth | not_found | rate_limit | budget | network | bad_response. Messages are safe to show to admins. */
final class TmdbException extends \RuntimeException
{
    public function __construct(public readonly string $kind, string $message, public readonly int $retryAfter = 0)
    {
        parent::__construct($message);
    }
}
