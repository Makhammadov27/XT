<?php

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        $token = Session::get('_csrf');
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            Session::set('_csrf', $token);
        }
        return $token;
    }

    public static function check(mixed $token): bool
    {
        $stored = Session::get('_csrf');
        return is_string($token) && is_string($stored) && hash_equals($stored, $token);
    }
}
