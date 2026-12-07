<?php

namespace App\Models;

use App\Core\Model;

class User extends Model
{
    public const ROLES = [
        'admin' => 'Administrator',
        'editor' => 'Muharrir',
        'user' => 'O‘quvchi',
    ];

    private const SELECT = 'SELECT u.id, u.name, u.email, u.daily_goal, u.is_active, u.last_login_at, u.created_at, r.slug AS role, r.name AS role_name
        FROM users u JOIN roles r ON r.id = u.role_id';

    public function find(int $id): ?array
    {
        return $this->one(self::SELECT . ' WHERE u.id = :id', ['id' => $id]);
    }

    public function findForLogin(string $email): ?array
    {
        return $this->one(
            'SELECT u.id, u.password_hash, u.is_active FROM users u WHERE u.email = :email',
            ['email' => mb_strtolower($email)]
        );
    }

    public function emailTaken(string $email, int $exceptId = 0): bool
    {
        return (bool) $this->value(
            'SELECT COUNT(*) FROM users WHERE email = :email AND id <> :id',
            ['email' => mb_strtolower($email), 'id' => $exceptId]
        );
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO users (role_id, name, email, password_hash, daily_goal)
             VALUES ((SELECT id FROM roles WHERE slug = :role), :name, :email, :hash, :goal)',
            [
                'role' => $data['role'],
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'goal' => (int) ($data['daily_goal'] ?? 10),
            ]
        );
    }

    public function updateByAdmin(int $id, array $data): void
    {
        $this->run(
            'UPDATE users SET name = :name, email = :email, daily_goal = :goal, is_active = :active,
                role_id = (SELECT id FROM roles WHERE slug = :role)
             WHERE id = :id',
            [
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'goal' => (int) $data['daily_goal'],
                'active' => (int) $data['is_active'],
                'role' => $data['role'],
                'id' => $id,
            ]
        );

        if (($data['password'] ?? '') !== '') {
            $this->changePassword($id, $data['password']);
        }
    }

    public function updateProfile(int $id, string $name, int $goal): void
    {
        $this->run('UPDATE users SET name = :name, daily_goal = :goal WHERE id = :id', compact('name', 'goal', 'id'));
    }

    public function changePassword(int $id, string $password): void
    {
        $this->run('UPDATE users SET password_hash = :hash WHERE id = :id', [
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $id,
        ]);
    }

    public function rehashIfNeeded(int $id, string $hash, string $password): void
    {
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->changePassword($id, $password);
        }
    }

    public function touchLogin(int $id): void
    {
        $this->run('UPDATE users SET last_login_at = NOW() WHERE id = :id', ['id' => $id]);
    }

    public function search(string $q, string $role, int $page): array
    {
        $where = ['1 = 1'];
        $params = [];

        if ($q !== '') {
            $where[] = '(u.name LIKE :q1 OR u.email LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        if (isset(self::ROLES[$role])) {
            $where[] = 'r.slug = :role';
            $params['role'] = $role;
        }

        $from = 'FROM users u JOIN roles r ON r.id = u.role_id WHERE ' . implode(' AND ', $where);
        $select = 'SELECT u.id, u.name, u.email, u.is_active, u.last_login_at, u.created_at, r.slug AS role, r.name AS role_name,
            (SELECT COUNT(*) FROM reviews rv WHERE rv.user_id = u.id) AS words_learning';

        return $this->paginate($select, $from . ' ORDER BY u.created_at DESC', $params, $page, 15);
    }

    public function counts(): array
    {
        return $this->all('SELECT r.slug, COUNT(u.id) AS total FROM roles r LEFT JOIN users u ON u.role_id = r.id GROUP BY r.slug');
    }
}
