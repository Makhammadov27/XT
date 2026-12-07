<?php

namespace App\Models;

use App\Core\Model;
use App\Core\Uploader;

class Media extends Model
{
    public function find(int $id): ?array
    {
        return $this->one(
            'SELECT m.*, d.title AS deck_title, d.visibility, d.owner_id AS deck_owner_id
             FROM media m JOIN decks d ON d.id = m.deck_id WHERE m.id = :id',
            ['id' => $id]
        );
    }

    public function forDeck(int $deckId): array
    {
        return $this->all('SELECT * FROM media WHERE deck_id = :deck ORDER BY kind, created_at DESC', ['deck' => $deckId]);
    }

    public function search(?array $user, array $f, int $page): array
    {
        $params = [];
        $where = [Deck::visibleSql($user, $params)];

        if ($f['q'] !== '') {
            $where[] = '(m.title LIKE :q1 OR m.original_name LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . addcslashes($f['q'], '%_\\') . '%';
        }
        if (isset(Uploader::TYPES[$f['kind']])) {
            $where[] = 'm.kind = :kind';
            $params['kind'] = $f['kind'];
        }

        $from = 'FROM media m JOIN decks d ON d.id = m.deck_id WHERE ' . implode(' AND ', $where) . ' ORDER BY m.created_at DESC';
        return $this->paginate('SELECT m.*, d.title AS deck_title, d.owner_id AS deck_owner_id', $from, $params, $page, 12);
    }

    public function create(int $deckId, int $ownerId, string $title, array $file): int
    {
        return $this->insert(
            'INSERT INTO media (deck_id, owner_id, kind, title, original_name, stored_name, mime, size)
             VALUES (:deck, :owner, :kind, :title, :original, :stored, :mime, :size)',
            [
                'deck' => $deckId,
                'owner' => $ownerId,
                'kind' => $file['kind'],
                'title' => $title,
                'original' => $file['original_name'],
                'stored' => $file['stored_name'],
                'mime' => $file['mime'],
                'size' => $file['size'],
            ]
        );
    }

    public function replace(int $id, string $title, ?array $file): void
    {
        if ($file === null) {
            $this->run('UPDATE media SET title = :title WHERE id = :id', ['title' => $title, 'id' => $id]);
            return;
        }

        $this->run(
            'UPDATE media SET title = :title, original_name = :original, stored_name = :stored, mime = :mime, size = :size
             WHERE id = :id',
            [
                'title' => $title,
                'original' => $file['original_name'],
                'stored' => $file['stored_name'],
                'mime' => $file['mime'],
                'size' => $file['size'],
                'id' => $id,
            ]
        );
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM media WHERE id = :id', ['id' => $id]);
    }

    public function coverFor(int $deckId): ?array
    {
        return $this->one(
            "SELECT id, title FROM media WHERE deck_id = :deck AND kind = 'image' ORDER BY id LIMIT 1",
            ['deck' => $deckId]
        );
    }
}
