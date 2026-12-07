<?php

namespace App\Core;

final class Url
{
    private static ?string $base = null;

    public static function base(): string
    {
        if (self::$base !== null) {
            return self::$base;
        }

        $configured = config('app.base');
        if ($configured !== null) {
            return self::$base = rtrim($configured, '/');
        }

        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        if ($dir !== '' && !str_starts_with($uri, $dir) && str_ends_with($dir, '/public')) {
            $dir = substr($dir, 0, -7);
        }

        return self::$base = $dir;
    }

    public static function isSecure(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }
}
