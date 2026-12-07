<?php

namespace App\Models;

use App\Core\Model;

class Message extends Model
{
    public function create(?int $userId, array $data, string $ip): int
    {
        return $this->insert(
            'INSERT INTO messages (user_id, name, email, body, ip) VALUES (:uid, :name, :email, :body, :ip)',
            [
                'uid' => $userId,
                'name' => $data['name'],
                'email' => $data['email'],
                'body' => $data['body'],
                'ip' => $ip,
            ]
        );
    }

    public function setMailStatus(int $id, string $status, ?string $error = null): void
    {
        $this->run(
            'UPDATE messages SET mail_status = :status, mail_error = :error WHERE id = :id',
            ['status' => $status, 'error' => $error !== null ? mb_substr($error, 0, 255) : null, 'id' => $id]
        );
    }

    public function search(array $f, int $page): array
    {
        $params = [];
        $where = ['1 = 1'];

        if ($f['q'] !== '') {
            $where[] = '(name LIKE :q1 OR email LIKE :q2 OR body LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . addcslashes($f['q'], '%_\\') . '%';
        }
        if ($f['status'] === 'unread') {
            $where[] = 'is_read = 0';
        } elseif (in_array($f['status'], ['sent', 'failed', 'pending'], true)) {
            $where[] = 'mail_status = :status';
            $params['status'] = $f['status'];
        }

        $from = 'FROM messages WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC';
        return $this->paginate('SELECT *', $from, $params, $page, 10);
    }

    public function markRead(int $id): void
    {
        $this->run('UPDATE messages SET is_read = 1 WHERE id = :id', ['id' => $id]);
    }

    public function unreadCount(): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM messages WHERE is_read = 0');
    }
}
