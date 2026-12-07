<?php

namespace App\Models;

use App\Core\Model;

class Word extends Model
{
    public const PARTS = [
        'noun' => 'Ot',
        'verb' => 'Feʼl',
        'adjective' => 'Sifat',
        'adverb' => 'Ravish',
        'phrase' => 'Ibora',
        'other' => 'Boshqa',
    ];

    private const SORTS = [
        'term' => 'w.term',
        'translation' => 'w.translation',
        'deck' => 'd.title',
        'created' => 'w.created_at',
        'due' => 'r.due_date',
    ];

    public function find(int $id): ?array
    {
        return $this->one(
            'SELECT w.*, d.title AS deck_title, d.language, d.level, d.visibility, d.owner_id, u.name AS author_name
             FROM words w
             JOIN decks d ON d.id = w.deck_id
             JOIN users u ON u.id = w.created_by
             WHERE w.id = :id',
            ['id' => $id]
        );
    }

    private function filtersSql(array $f, ?array $user): array
    {
        $params = ['me' => (int) ($user['id'] ?? 0)];
        $where = [Deck::visibleSql($user, $params)];

        if ($f['archived'] === '1' && $user) {
            $where[] = 'w.archived_at IS NOT NULL';
            $where[] = Deck::editableSql($user, $params);
        } else {
            $where[] = 'w.archived_at IS NULL';
        }

        if ($f['q'] !== '') {
            $where[] = '(w.term LIKE :q1 OR w.translation LIKE :q2 OR w.example LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . addcslashes($f['q'], '%_\\') . '%';
        }
        if ((int) $f['deck'] > 0) {
            $where[] = 'w.deck_id = :deck';
            $params['deck'] = (int) $f['deck'];
        }
        if (isset(Deck::LANGUAGES[$f['language']])) {
            $where[] = 'd.language = :language';
            $params['language'] = $f['language'];
        }
        if (isset(self::PARTS[$f['pos']])) {
            $where[] = 'w.part_of_speech = :pos';
            $params['pos'] = $f['pos'];
        }

        $from = 'FROM words w
            JOIN decks d ON d.id = w.deck_id
            LEFT JOIN reviews r ON r.word_id = w.id AND r.user_id = :me
            WHERE ' . implode(' AND ', $where);

        $sort = self::SORTS[$f['sort']] ?? 'w.term';
        $dir = $f['dir'] === 'desc' ? 'DESC' : 'ASC';
        $order = $sort === 'r.due_date' ? "r.due_date IS NULL, r.due_date $dir" : "$sort $dir";

        return [$from, $params, " ORDER BY $order, w.id"];
    }

    public function search(array $filters, ?array $user, int $page): array
    {
        [$from, $params, $order] = $this->filtersSql($filters, $user);
        $select = 'SELECT w.id, w.term, w.translation, w.transcription, w.part_of_speech, w.deck_id, w.archived_at,
            d.title AS deck_title, d.language, d.owner_id, r.due_date, r.stage';

        $total = (int) $this->value('SELECT COUNT(*) ' . $from, $params);
        $pages = max(1, (int) ceil($total / 12));
        $page = min($page, $pages);

        $params['limit'] = 12;
        $params['offset'] = ($page - 1) * 12;
        $items = $this->all($select . ' ' . $from . $order . ' LIMIT :limit OFFSET :offset', $params);

        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'perPage' => 12];
    }

    public function exportRows(array $filters, ?array $user): \Generator
    {
        [$from, $params, $order] = $this->filtersSql($filters, $user);
        $stmt = $this->run(
            'SELECT w.term, w.transcription, w.translation, w.part_of_speech, w.example, w.example_translation,
                d.title AS deck_title, d.language, r.due_date ' . $from . $order,
            $params
        );

        while ($row = $stmt->fetch()) {
            yield [
                $row['term'],
                $row['transcription'],
                $row['translation'],
                self::PARTS[$row['part_of_speech']] ?? '',
                $row['example'],
                $row['example_translation'],
                $row['deck_title'],
                Deck::LANGUAGES[$row['language']] ?? $row['language'],
                $row['due_date'] ? fmt_date($row['due_date']) : '',
            ];
        }
    }

    public function forDeck(int $deckId, ?int $userId, bool $withArchived = false): array
    {
        return $this->all(
            'SELECT w.*, r.due_date, r.stage FROM words w
             LEFT JOIN reviews r ON r.word_id = w.id AND r.user_id = :me
             WHERE w.deck_id = :deck' . ($withArchived ? '' : ' AND w.archived_at IS NULL') . '
             ORDER BY w.archived_at IS NOT NULL, w.term',
            ['me' => (int) $userId, 'deck' => $deckId]
        );
    }

    public function termTaken(int $deckId, string $term, int $exceptId = 0): bool
    {
        return (bool) $this->value(
            'SELECT COUNT(*) FROM words WHERE deck_id = :deck AND term = :term AND id <> :id',
            ['deck' => $deckId, 'term' => $term, 'id' => $exceptId]
        );
    }

    public function create(int $userId, array $data): int
    {
        return $this->insert(
            'INSERT INTO words (deck_id, term, translation, transcription, part_of_speech, example, example_translation, created_by)
             VALUES (:deck, :term, :translation, :transcription, :pos, :example, :example_tr, :author)',
            $this->bindings($data) + ['author' => $userId]
        );
    }

    public function update(int $id, array $data): void
    {
        $this->run(
            'UPDATE words SET deck_id = :deck, term = :term, translation = :translation, transcription = :transcription,
                part_of_speech = :pos, example = :example, example_translation = :example_tr
             WHERE id = :id',
            $this->bindings($data) + ['id' => $id]
        );
    }

    private function bindings(array $data): array
    {
        $nullable = fn (string $key) => $data[$key] !== '' ? $data[$key] : null;

        return [
            'deck' => (int) $data['deck_id'],
            'term' => $data['term'],
            'translation' => $data['translation'],
            'transcription' => $nullable('transcription'),
            'pos' => $data['part_of_speech'],
            'example' => $nullable('example'),
            'example_tr' => $nullable('example_translation'),
        ];
    }

    public function hasHistory(int $id): bool
    {
        return (bool) $this->value(
            'SELECT (SELECT COUNT(*) FROM reviews WHERE word_id = :a) + (SELECT COUNT(*) FROM exercise_items WHERE word_id = :b)',
            ['a' => $id, 'b' => $id]
        );
    }

    public function archive(int $id): void
    {
        $this->run('UPDATE words SET archived_at = NOW() WHERE id = :id', ['id' => $id]);
    }

    public function restore(int $id): void
    {
        $this->run('UPDATE words SET archived_at = NULL WHERE id = :id', ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM words WHERE id = :id', ['id' => $id]);
    }

    public function suggestions(string $q, ?array $user): array
    {
        $params = ['q1' => addcslashes($q, '%_\\') . '%', 'q2' => addcslashes($q, '%_\\') . '%'];
        $visible = Deck::visibleSql($user, $params);

        return $this->all(
            "SELECT w.id, w.term, w.translation FROM words w JOIN decks d ON d.id = w.deck_id
             WHERE $visible AND w.archived_at IS NULL AND (w.term LIKE :q1 OR w.translation LIKE :q2)
             ORDER BY w.term LIMIT 8",
            $params
        );
    }
}
