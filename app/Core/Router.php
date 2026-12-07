<?php

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $pattern, array $handler, array $guards = []): void
    {
        $this->add('GET', $pattern, $handler, $guards);
    }

    public function post(string $pattern, array $handler, array $guards = []): void
    {
        $this->add('POST', $pattern, $handler, $guards);
    }

    private function add(string $method, string $pattern, array $handler, array $guards): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[1-9]\d{0,9})', $pattern) . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'guards');
    }

    public function dispatch(Request $request): void
    {
        $allowed = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $matches)) {
                continue;
            }
            if ($route['method'] !== $request->method) {
                $allowed[] = $route['method'];
                continue;
            }

            $params = array_map('intval', array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));

            try {
                if ($request->isPost() && !Csrf::check($_POST['_token'] ?? null)) {
                    throw new HttpException(419);
                }
                $this->runGuards($route['guards'], $request);

                [$class, $action] = $route['handler'];
                (new $class($request))->$action(...array_values($params));
            } catch (HttpException $e) {
                View::error($e->status, $e->getMessage());
            }
            return;
        }

        if ($allowed) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
            View::error(405);
            return;
        }

        View::error(404);
    }

    private function runGuards(array $guards, Request $request): void
    {
        foreach ($guards as $guard) {
            [$name, $arg] = array_pad(explode(':', $guard, 2), 2, null);

            if ($name === 'auth' && !Auth::check()) {
                Session::set('intended', $request->method === 'GET' ? $request->path : null);
                flash('info', 'Davom etish uchun tizimga kiring.');
                redirect('/login');
            }

            if ($name === 'guest' && Auth::check()) {
                redirect('/dashboard');
            }

            if ($name === 'role') {
                if (!Auth::check()) {
                    redirect('/login');
                }
                if (!Auth::is(...explode(',', (string) $arg))) {
                    throw new HttpException(403);
                }
            }
        }
    }
}
