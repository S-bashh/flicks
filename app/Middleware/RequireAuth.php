<?php
declare(strict_types=1);
namespace App\Middleware;

use App\Core\{Auth, Request};

final class RequireAuth
{
    public function handle(Request $req): void
    {
        if (!Auth::check()) {
            if ($req->method() === 'GET') {
                $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
                $_SESSION['intended'] = safe_return_to($req->path() . ($query !== '' ? '?' . $query : ''))
                    ?? $req->path();
            }
            flash('info', 'Please sign in to continue.');
            redirect('login');
        }
    }
}
