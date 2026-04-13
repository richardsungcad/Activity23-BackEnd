<?php

namespace App;

class Router
{
    private $routes = [];
    private $method;
    private $path;

    public function post($path, $callback)
    {
        $this->routes['POST'][$path] = $callback;
    }

    public function get($path, $callback)
    {
        $this->routes['GET'][$path] = $callback;
    }

    public function put($path, $callback)
    {
        $this->routes['PUT'][$path] = $callback;
    }

    public function delete($path, $callback)
    {
        $this->routes['DELETE'][$path] = $callback;
    }

    public function dispatch()
    {
        $this->method = $_SERVER['REQUEST_METHOD'];
        $this->path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Remove base path if exists
        $basePath = '/laravel-api';
        if (strpos($this->path, $basePath) === 0) {
            $this->path = substr($this->path, strlen($basePath));
        }

        if (empty($this->path)) {
            $this->path = '/';
        }

        // Find matching route
        if (isset($this->routes[$this->method])) {
            // Try exact match first
            if (isset($this->routes[$this->method][$this->path])) {
                $callback = $this->routes[$this->method][$this->path];
                return $this->executeRoute($callback);
            }

            // Try dynamic routes
            foreach ($this->routes[$this->method] as $routePath => $callback) {
                $params = [];
                if ($this->matchDynamicRoute($routePath, $this->path, $params)) {
                    return $this->executeRoute($callback, $params);
                }
            }
        }

        Response::error('Route not found', 404);
    }

    private function matchDynamicRoute($routePath, $requestPath, &$params = [])
    {
        // Only process routes with parameters
        if (strpos($routePath, '{') === false) {
            return false;
        }

        // Split paths into parts
        $routeParts = array_filter(explode('/', $routePath), function($v) { return $v !== ''; });
        $requestParts = array_filter(explode('/', $requestPath), function($v) { return $v !== ''; });

        // Must have same number of parts
        if (count($routeParts) !== count($requestParts)) {
            return false;
        }

        // Check each part
        foreach (array_values($routeParts) as $index => $routePart) {
            $requestPart = array_values($requestParts)[$index];
            
            // Check if route part is a parameter
            if (preg_match('/^\{(\w+)\}$/', $routePart, $matches)) {
                $params[$matches[1]] = $requestPart;
            } else if ($routePart !== $requestPart) {
                // Non-parameter parts must match exactly
                return false;
            }
        }

        return true;
    }

    private function executeRoute($callback, $params = [])
    {
        if (is_string($callback)) {
            [$controller, $method] = explode('@', $callback);
            $controllerClass = "App\\Http\\Controllers\\$controller";
            $instance = new $controllerClass();
            
            // Pass parameters to controller method
            if (!empty($params)) {
                return $instance->$method(...array_values($params));
            }
            return $instance->$method();
        } else {
            return $callback();
        }
    }
}

return function() {
    $router = new Router();

    // Auth Routes
    $router->post('/register', 'AuthController@register');
    $router->post('/login', 'AuthController@login');
    $router->get('/verify-email', 'AuthController@verifyEmail');
    $router->post('/forgot-password', 'AuthController@forgotPassword');
    $router->post('/reset-password', 'AuthController@resetPassword');
    $router->get('/profile', 'AuthController@getProfile');
    $router->put('/profile', 'AuthController@updateProfile');

    // User Profile Routes
    $router->put('/users/profile/{id}', 'AuthController@updateProfile');
    $router->post('/users/profile/{id}/upload', 'AuthController@uploadProfilePicture');
    $router->post('/users/change-password/{id}', 'AuthController@changePassword');

    // Development: Get verification code for testing
    if (getenv('APP_ENV') === 'local') {
        $router->get('/dev/verify-code/{email}', 'AuthController@getVerificationCodeForDev');
    }

    $router->dispatch();
};
