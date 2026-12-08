<?php
declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {   // let `php -S` serve real static files (assets, uploads) itself
    $static = __DIR__ . rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (is_file($static) && !str_ends_with($static, '.php')) {
        return false;
    }
}

$root = dirname(__DIR__);
require $root . '/app/Core/Autoloader.php';
require $root . '/app/Core/helpers.php';

App\Core\Autoloader::register($root);
App\Core\Env::load($root . '/.env');
App\Core\Config::load($root . '/config');

$debug = config('app.debug', false);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', $root . '/storage/logs/php-error.log');

set_exception_handler(static function (Throwable $e) use ($debug): void {
    error_log((string) $e);
    http_response_code(500);
    echo $debug ? '<pre>' . htmlspecialchars((string) $e) . '</pre>' : 'Something went wrong. Please try again later.';
});

header_remove('X-Powered-By');
App\Core\ProductionConfig::assertValid();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; base-uri 'self'; object-src 'none'; form-action 'self'; frame-ancestors 'self'; img-src 'self' data: https://image.tmdb.org; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-src https://www.youtube-nocookie.com https://framextv.fun");

date_default_timezone_set('UTC');
if (str_starts_with((string) config('app.url'), 'https://') && config('app.env') === 'production') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
App\Core\Session::start();
App\Core\Auth::enforcePasswordChange(new App\Core\Request());

$router = new App\Core\Router();
require $root . '/routes/web.php';
$router->dispatch(new App\Core\Request());
