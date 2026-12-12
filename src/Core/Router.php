<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Lekki router obsługujący metody GET/POST, parametry ścieżki ({id}, {slug})
 * oraz globalną, obowiązkową weryfikację tokena CSRF dla każdego żądania POST.
 */
final class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, handler: array{0: class-string, 1: string}|callable}> */
    private array $routes = [];

    /** @param array{0: class-string, 1: string}|callable $handler */
    public function get(string $pattern, array|callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    /** @param array{0: class-string, 1: string}|callable $handler */
    public function post(string $pattern, array|callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    /** @param array{0: class-string, 1: string}|callable $handler */
    private function add(string $method, string $pattern, array|callable $handler): void
    {
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);
        $this->routes[] = [
            'method'  => $method,
            'pattern' => $pattern,
            'regex'   => '#^' . $regex . '$#',
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = rtrim($path, '/') ?: '/';
        $method = strtoupper($method);

        // Globalna ochrona CSRF dla wszystkich żądań mutujących (POST)
        if ($method === 'POST') {
            $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            if (!Csrf::verify(is_string($token) ? $token : null)) {
                http_response_code(403);
                View::render('errors/403', [
                    'title'   => 'Błąd bezpieczeństwa (CSRF)',
                    'message' => 'Nieprawidłowy lub wygasły token bezpieczeństwa formularza. Odśwież stronę i spróbuj ponownie.',
                ]);
                return;
            }
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($matches as $key => $val) {
                    if (is_string($key)) {
                        $params[$key] = urldecode($val);
                    }
                }

                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$class, $action] = $handler;
                    $controller = new $class();
                    $controller->$action(...array_values($params));
                } else {
                    $handler(...array_values($params));
                }
                Session::clearOld();
                return;
            }
        }

        http_response_code(404);
        View::render('errors/404', ['title' => 'Nie znaleziono strony']);
    }
}
