<?php

namespace App\Models;

use App\Core\Model;

class Deck extends Model
{
    public const LANGUAGES = [
        'en' => 'Ingliz tili',
        'de' => 'Nemis tili',
        'ru' => 'Rus tili',
        'ko' => 'Koreys tili',
        'fr' => 'Fransuz tili',
        'tr' => 'Turk tili',
        'ar' => 'Arab tili',
        'zh' => 'Xitoy tili',
        'ja' => 'Yapon tili',
        'es' => 'Ispan tili',
    ];

    public const SPEECH_CODES = [
        'en' => 'en-US', 'de' => 'de-DE', 'ru' => 'ru-RU', 'ko' => 'ko-KR', 'fr' => 'fr-FR',
        'tr' => 'tr-TR', 'ar' => 'ar-SA', 'zh' => 'zh-CN', 'ja' => 'ja-JP', 'es' => 'es-ES',
    ];

    public const LEVELS = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];

    private const SORTS = [
        'title' => 'd.title',
        'level' => 'd.level',
        'words' => 'words_count',
        'created' => 'd.created_at',
    ];

    public static function visibleSql(?array $user, array &$params, string $alias = 'd'): string
    {
        if ($user === null) {
            return "$alias.visibility = 'public'";
        }
        if ($user['role'] === 'admin') {
            return '1 = 1';
        }
        $params['viewer_id'] = (int) $user['id'];
        return "($alias.visibility = 'public' OR $alias.owner_id = :viewer_id)";
    }

    public static function editableSql(array $user, array &$params, string $alias = 'd'): string
    {
        if ($user['role'] === 'admin') {
            return '1 = 1';
        }
        $params['editor_id'] = (int) $user['id'];
        return "$alias.owner_id = :editor_id";
    }

    public static function canView(array $deck, ?array $user): bool
    {
        return $deck['visibility'] === 'public'
            || ($user && ($user['role'] === 'admin' || (int) $deck['owner_id'] === (int) $user['id']));
    }

    public static function canEdit(array $deck, ?array $user): bool
    {
        return $user !== null && ($user['role'] === 'admin' || (int) $deck['owner_id'] === (int) $user['id']);
    }

    public function find(int $id): ?array
    {
        return $this->one(
            'SELECT d.*, u.name AS owner_name,
                (SELECT COUNT(*) FROM words w WHERE w.deck_id = d.id AND w.archived_at IS NULL) AS words_count,
                (SELECT COUNT(*) FROM words w WHERE w.deck_id = d.id) AS all_words_count,
                (SELECT COUNT(*) FROM media m WHERE m.deck_id = d.id) AS media_count
             FROM decks d JOIN users u ON u.id = d.owner_id WHERE d.id = :id',
            ['id' => $id]
        );
    }

    public function search(array $filters, ?array $user, int $page): array
    {
        $params = [];
        $where = [self::visibleSql($user, $params)];

        if ($filters['q'] !== '') {
            $where[] = '(d.title LIKE :q1 OR d.description LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . addcslashes($filters['q'], '%_\\') . '%';
        }
        if (isset(self::LANGUAGES[$filters['language']])) {
            $where[] = 'd.language = :language';
            $params['language'] = $filters['language'];
        }
        if (in_array($filters['level'], self::LEVELS, true)) {
            $where[] = 'd.level = :level';
            $params['level'] = $filters['level'];
        }
        if ($filters['mine'] === '1' && $user) {
            $where[] = 'd.owner_id = :mine';
            $params['mine'] = (int) $user['id'];
        }

        $sort = self::SORTS[$filters['sort']] ?? 'd.created_at';
        $dir = $filters['dir'] === 'asc' ? 'ASC' : 'DESC';

        $select = 'SELECT d.id, d.title, d.language, d.level, d.description, d.visibility, d.owner_id, d.created_at,
            u.name AS owner_name,
            (SELECT COUNT(*) FROM words w WHERE w.deck_id = d.id AND w.archived_at IS NULL) AS words_count';
        $from = 'FROM decks d JOIN users u ON u.id = d.owner_id WHERE ' . implode(' AND ', $where);

        $countFrom = 'FROM decks d WHERE ' . implode(' AND ', $where);
        $total = (int) $this->value('SELECT COUNT(*) ' . $countFrom, $params);
        $pages = max(1, (int) ceil($total / 9));
        $page = min($page, $pages);

        $params['limit'] = 9;
        $params['offset'] = ($page - 1) * 9;
        $items = $this->all("$select $from ORDER BY $sort $dir, d.id DESC LIMIT :limit OFFSET :offset", $params);

        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'perPage' => 9];
    }

    public function options(?array $user, bool $editableOnly = true): array
    {
        if ($user === null && $editableOnly) {
            return [];
        }
        $params = [];
        $where = $editableOnly ? self::editableSql($user, $params) : self::visibleSql($user, $params);
        return $this->all("SELECT d.id, d.title, d.language FROM decks d WHERE $where ORDER BY d.title", $params);
    }

    public function titleTaken(int $ownerId, string $title, int $exceptId = 0): bool
    {
        return (bool) $this->value(
            'SELECT COUNT(*) FROM decks WHERE owner_id = :owner AND title = :title AND id <> :id',
            ['owner' => $ownerId, 'title' => $title, 'id' => $exceptId]
        );
    }

    public function create(int $ownerId, array $data): int
    {
        return $this->insert(
            'INSERT INTO decks (owner_id, title, language, level, description, visibility)
             VALUES (:owner, :title, :language, :level, :description, :visibility)',
            [
                'owner' => $ownerId,
                'title' => $data['title'],
                'language' => $data['language'],
                'level' => $data['level'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'visibility' => $data['visibility'],
            ]
        );
    }

    public function update(int $id, array $data): void
    {
        $this->run(
            'UPDATE decks SET title = :title, language = :language, level = :level,
                description = :description, visibility = :visibility WHERE id = :id',
            [
                'title' => $data['title'],
                'language' => $data['language'],
                'level' => $data['level'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'visibility' => $data['visibility'],
                'id' => $id,
            ]
        );
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM decks WHERE id = :id', ['id' => $id]);
    }

    public function progressFor(int $deckId, int $userId): array
    {
        return $this->one(
            "SELECT
                COUNT(w.id) AS total,
                SUM(r.id IS NOT NULL) AS started,
                SUM(r.stage = 'mastered') AS mastered,
                SUM(r.due_date <= CURDATE()) AS due
             FROM words w
             LEFT JOIN reviews r ON r.word_id = w.id AND r.user_id = :uid
             WHERE w.deck_id = :deck AND w.archived_at IS NULL",
            ['uid' => $userId, 'deck' => $deckId]
        ) ?? [];
    }

    public function popular(int $limit = 3): array
    {
        return $this->all(
            "SELECT d.id, d.title, d.language, d.level, d.description,
                (SELECT COUNT(*) FROM words w WHERE w.deck_id = d.id AND w.archived_at IS NULL) AS words_count,
                (SELECT COUNT(*) FROM exercises e WHERE e.deck_id = d.id) AS runs
             FROM decks d WHERE d.visibility = 'public'
             ORDER BY runs DESC, words_count DESC LIMIT :limit",
            ['limit' => $limit]
        );
    }
}
