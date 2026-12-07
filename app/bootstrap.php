<?php

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/app/helpers.php';

$config = require BASE_PATH . '/config/config.php';
if (is_file(BASE_PATH . '/config/config.local.php')) {
    $config = array_replace_recursive($config, require BASE_PATH . '/config/config.local.php');
}
App\Core\Config::load($config);

date_default_timezone_set(config('app.timezone', 'Asia/Tashkent'));

error_reporting(E_ALL);
ini_set('display_errors', config('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');

set_exception_handler([App\Core\ErrorHandler::class, 'handle']);

App\Core\Session::start();
