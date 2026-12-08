<?php
declare(strict_types=1);
namespace App\Core;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, array $handler, array $middleware = []): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[A-Za-z0-9\-_]+)', $pattern) . '$#';
        $this->routes[] = [$method, $regex, $handler, $middleware];
    }

    public function get(string $p, array $h, array $m = []): void  { $this->add('GET', $p, $h, $m); }
    public function post(string $p, array $h, array $m = []): void { $this->add('POST', $p, $h, $m); }

    public function dispatch(Request $req): void
    {
        $path = $req->path();
        foreach ($this->routes as [$method, $regex, $handler, $middleware]) {
            if ($method !== $req->method() || !preg_match($regex, $path, $m)) {
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            foreach ($middleware as $mw) {
                [$cls, $arg] = array_pad(explode(':', $mw, 2), 2, null);
                (new $cls(...($arg !== null ? [$arg] : [])))->handle($req);
            }
            [$class, $action] = $handler;
            (new $class())->$action($req, ...array_values($params));
            return;
        }
        http_response_code(404);
        View::render('pages/errors/404', ['title' => 'Page not found']);
    }
}
