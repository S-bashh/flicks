<?php
declare(strict_types=1);
namespace App\Middleware;

use App\Core\{Csrf, Request, View};

final class CsrfMiddleware
{
    /** 403 rather than the non-standard 419: Apache turns unknown status codes into 500 errors. */
    public function handle(Request $req): void
    {
        if (!Csrf::valid($req->input('_csrf'))) {
            http_response_code(403);
            View::render('pages/errors/csrf', ['title' => 'Session expired', 'robots' => 'noindex']);
            exit;
        }
    }
}
