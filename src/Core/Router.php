<?php
namespace Kalendarz\Core;

class Router {
    private array $routes = [];
    private array $params = [];

    public function get(string $path, array $handler): self {
        $this->routes['GET'][$path] = $handler;
        return $this;
    }

    public function post(string $path, array $handler): self {
        $this->routes['POST'][$path] = $handler;
        return $this;
    }

    public function put(string $path, array $handler): self {
        $this->routes['PUT'][$path] = $handler;
        return $this;
    }

    public function delete(string $path, array $handler): self {
        $this->routes['DELETE'][$path] = $handler;
        return $this;
    }

    public function dispatch(string $uri, string $method): void {
        $uri = $this->normalizeUri($uri);
        
        if (isset($this->routes[$method][$uri])) {
            $handler = $this->routes[$method][$uri];
            $this->callHandler($handler);
            return;
        }

        // Check for dynamic routes like /volunteers/{id}
        foreach ($this->routes[$method] ?? [] as $route => $handler) {
            if ($this->match($route, $uri)) {
                $this->callHandler($handler);
                return;
            }
        }

        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Route not found', 'uri' => $uri]);
    }

    private function normalizeUri(string $uri): string {
        $uri = parse_url($uri, PHP_URL_PATH);
        $uri = trim($uri, '/');
        return $uri ?: '/';
    }

    private function match(string $route, string $uri): bool {
        $route = trim($route, '/');
        $pattern = preg_replace('/\{([a-z]+)\}/', '(?P<$1>[^/]+)', $route);
        $pattern = "#^{$pattern}$#";
        return preg_match($pattern, $uri) === 1;
    }

    private function callHandler(array $handler): void {
        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            if (class_exists($class)) {
                $instance = new $class();
                if (method_exists($instance, $method)) {
                    $instance->$method();
                    return;
                }
            }
        }
        
        http_response_code(500);
        echo json_encode(['error' => 'Handler not found']);
    }
}