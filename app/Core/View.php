<?php
declare(strict_types=1);
namespace App\Core;

final class View
{
    public static function render(string $view, array $data = [], string $layout = 'layouts/main'): void
    {
        $root = dirname(__DIR__, 2) . '/resources/views/';
        extract($data, EXTR_SKIP);
        ob_start();
        require $root . $view . '.php';
        $content = ob_get_clean();
        require $root . $layout . '.php';
    }

    public static function notFound(): void
    {
        http_response_code(404);
        self::render("pages/errors/404", ["title" => "Page not found", "robots" => "noindex"]);
    }

    public static function forbidden(): void
    {
        http_response_code(403);
        self::render('pages/errors/403', ['title' => 'Access denied', 'robots' => 'noindex']);
    }
}
