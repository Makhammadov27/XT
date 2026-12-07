<?php

namespace App\Core;

use Throwable;

final class ErrorHandler
{
    public static function handle(Throwable $e): void
    {
        $line = sprintf(
            "[%s] %s: %s in %s:%d\n",
            date('Y-m-d H:i:s'),
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
        @file_put_contents(BASE_PATH . '/storage/logs/app.log', $line, FILE_APPEND | LOCK_EX);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (config('app.debug')) {
            http_response_code(500);
            echo '<pre>' . e((string) $e) . '</pre>';
            return;
        }

        try {
            View::error(500);
        } catch (Throwable) {
            http_response_code(500);
            echo 'Server xatosi.';
        }
    }
}
