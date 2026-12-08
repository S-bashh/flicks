<?php
declare(strict_types=1);
namespace App\Middleware;

use App\Core\{Auth, Request, View};

/** Argument "*" = any staff role; otherwise a permission name. Non-staff users get a 404 so the admin area is not advertised. */
final class RequirePermission
{
    public function __construct(private string $permission = '*') {}

    public function handle(Request $req): void
    {
        if (!Auth::isStaff()) {
            View::notFound();
            exit;
        }
        if ($this->permission !== '*' && !Auth::can($this->permission)) {
            View::forbidden();
            exit;
        }
    }
}
