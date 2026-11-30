<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Small router: GET/POST routes, {param} placeholders, prefix groups and named middleware.
 *
 *   $router->get('/product/{slug}', [ProductController::class, 'show']);
 *   $router->group(['prefix' => '/admin', 'middleware' => ['admin']], function (Router $r) { ... });
 */
final class Router
{
    private array $routes = [];
    private array $groupStack = [];

    /** Short names → middleware classes. 'csrf' runs on every POST automatically. */
    private array $middlewareMap = [
        'csrf'    => \App\Middleware\CsrfMiddleware::class,
        'auth'    => \App\Middleware\AuthMiddleware::class,
        'guest'   => \App\Middleware\GuestMiddleware::class,
        'admin'   => \App\Middleware\AdminMiddleware::class,
        'nocache' => \App\Middleware\NoCacheMiddleware::class,
    ];

    public function get(string $path, array|callable $action, array $middleware = []): void
    {
        $this->add('GET', $path, $action, $middleware);
    }

    public function post(string $path, array|callable $action, array $middleware = []): void
    {
        $this->add('POST', $path, $action, $middleware);
    }

    public function group(array $attrs, callable $routes): void
    {
        $this->groupStack[] = $attrs;
        $routes($this);
        array_pop($this->groupStack);
    }

    private function add(string $method, string $path, array|callable $action, array $middleware): void
    {
        $prefix = '';
        $groupMw = [];
        foreach ($this->groupStack as $g) {
            $prefix .= $g['prefix'] ?? '';
            $groupMw = array_merge($groupMw, $g['middleware'] ?? []);
        }
        $full = '/' . trim($prefix . '/' . trim($path, '/'), '/');
        $regex = '#^' . preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[A-Za-z0-9\-_.]+)', $full) . '$#';

        $this->routes[] = [
            'method'     => $method,
            'regex'      => $regex,
            'action'     => $action,
            'middleware' => array_merge($groupMw, $middleware),
        ];
    }

    public function dispatch(Request $request): void
    {
        $pathMatched = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $m)) {
                continue;
            }
            $pathMatched = true;
            $method = $request->method === 'HEAD' ? 'GET' : $request->method;
            if ($route['method'] !== $method) {
                continue;
            }
            $request->params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

            $middleware = $route['middleware'];
            if ($request->method === 'POST' && !in_array('!csrf', $middleware, true)) {
                array_unshift($middleware, 'csrf');
            }
            foreach ($middleware as $name) {
                if ($name === '!csrf') {
                    continue;
                }
                [$key, $arg] = array_pad(explode(':', $name, 2), 2, null);
                $class = $this->middlewareMap[$key] ?? throw new \LogicException("Unknown middleware {$key}");
                (new $class())->handle($request, $arg);
            }

            $action = $route['action'];
            if (is_array($action)) {
                [$class, $method] = $action;
                (new $class())->$method($request);
            } else {
                $action($request);
            }
            return;
        }

        throw new HttpException($pathMatched ? 405 : 404);
    }
}
