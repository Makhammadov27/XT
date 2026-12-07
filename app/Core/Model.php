<?php

namespace App\Core;

use PDO;
use PDOStatement;

abstract class Model
{
    protected function db(): PDO
    {
        return Database::pdo();
    }

    protected function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db()->prepare($sql);
        foreach ($params as $key => $value) {
            $name = is_int($key) ? $key + 1 : ':' . ltrim($key, ':');
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $stmt->bindValue($name, $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    protected function one(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row ?: null;
    }

    protected function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    protected function value(string $sql, array $params = []): mixed
    {
        return $this->run($sql, $params)->fetchColumn();
    }

    protected function insert(string $sql, array $params = []): int
    {
        $this->run($sql, $params);
        return (int) $this->db()->lastInsertId();
    }

    protected function paginate(string $select, string $from, array $params, int $page, int $perPage = 10): array
    {
        $total = (int) $this->value('SELECT COUNT(*) ' . $from, $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        $params['limit'] = $perPage;
        $params['offset'] = ($page - 1) * $perPage;
        $items = $this->all($select . ' ' . $from . ' LIMIT :limit OFFSET :offset', $params);

        return compact('items', 'total', 'page', 'pages', 'perPage');
    }
}
