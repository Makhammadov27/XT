<?php

namespace App\Core;

final class Throttle
{
    public static function tooMany(string $key, int $max, int $seconds): bool
    {
        $stmt = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM throttle WHERE throttle_key = ? AND created_at > (NOW() - INTERVAL ? SECOND)'
        );
        $stmt->execute([$key, $seconds]);
        return (int) $stmt->fetchColumn() >= $max;
    }

    public static function hit(string $key): void
    {
        Database::pdo()->prepare('INSERT INTO throttle (throttle_key, created_at) VALUES (?, NOW())')->execute([$key]);

        if (random_int(1, 50) === 1) {
            Database::pdo()->exec('DELETE FROM throttle WHERE created_at < (NOW() - INTERVAL 1 DAY)');
        }
    }

    public static function clear(string $key): void
    {
        Database::pdo()->prepare('DELETE FROM throttle WHERE throttle_key = ?')->execute([$key]);
    }
}
