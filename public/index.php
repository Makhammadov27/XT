<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
    if ($path !== '/' && is_file(__DIR__ . $path)) {
        return false;
    }
}

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/bootstrap.php';

$router = require BASE_PATH . '/app/routes.php';
$router->dispatch(App\Core\Request::capture());
