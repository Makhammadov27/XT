<?php

namespace App\Models;

use App\Core\Model;
use DateTimeImmutable;

class Review extends Model
{
    public const STAGES = [
        'learning' => 'O‘rganilmoqda',
        'reviewing' => 'Takrorlanmoqda',
        'mastered' => 'Yodlangan',
    ];

    public const QUALITY = [
        1 => 'Bilmadim',
        3 => 'Qiynaldim',
        4 => 'Bildim',
        5 => 'Juda oson',
    ];

    private const SORTS = [
        'due' => 'r.due_date',
        'term' => 'w.term',
        'ease' => 'r.ease_factor',
        'interval' => 'r.interval_days',
    ];

    public static function next(?array $state, int $quality, string $today = 'today'): array
    {
        $repetitions = (int) ($state['repetitions'] ?? 0);
        $interval = (int) ($state['interval_days'] ?? 0);
        $ease = (float) ($state['ease_factor'] ?? 2.5);
        $lapses = (int) ($state['lapses'] ?? 0);

        if ($quality < 3) {
            $repetitions = 0;
            $interval = 1;
            $lapses++;
        } else {
            $repetitions++;
            $interval = match ($repetitions) {
                1 => 1,
                2 => 6,
                default => (int) round(max(1, $interval) * $ease),
            };
        }

        $ease += 0.1 - (5 - $quality) * (0.08 + (5 - $quality) * 0.02);
        $ease = round(min(5.0, max(1.3, $ease)), 2);
        $interval = min($interval, 365);

        $stage = match (true) {
            $interval >= 21 => 'mastered',
            $repetitions >= 2 => 'reviewing',
            default => 'learning',
        };

        $due = (new DateTimeImmutable($today))->modify("+$interval day")->format('Y-m-d');

        return [
            'repetitions' => $repetitions,
            'interval_days' => $interval,
            'ease_factor' => $ease,
            'lapses' => $lapses,
            'stage' => $stage,
            'due_date' => $due,
        ];
    }

    private function filtersSql(int $userId, array $f): array
    {
        $params = ['uid' => $userId];
        $where = ['r.user_id = :uid', 'w.archived_at IS NULL'];

        if ($f['q'] !== '') {
            $where[] = '(w.term LIKE :q1 OR w.translation LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . addcslashes($f['q'], '%_\\') . '%';
        }
        if ((int) $f['deck'] > 0) {
            $where[] = 'w.deck_id = :deck';
            $params['deck'] = (int) $f['deck'];
        }
        if (isset(self::STAGES[$f['stage']])) {
            $where[] = 'r.stage = :stage';
            $params['stage'] = $f['stage'];
        }
        $where[] = match ($f['when']) {
            'overdue' => 'r.due_date < CURDATE()',
            'today' => 'r.due_date <= CURDATE()',
            'week' => 'r.due_date BETWEEN CURDATE() + INTERVAL 1 DAY AND CURDATE() + INTERVAL 7 DAY',
            'later' => 'r.due_date > CURDATE() + INTERVAL 7 DAY',
            default => '1 = 1',
        };

        $from = 'FROM reviews r JOIN words w ON w.id = r.word_id JOIN decks d ON d.id = w.deck_id WHERE ' . implode(' AND ', $where);
        $sort = self::SORTS[$f['sort']] ?? 'r.due_date';
        $dir = $f['dir'] === 'desc' ? 'DESC' : 'ASC';

        return [$from, $params, " ORDER BY $sort $dir, w.term"];
    }

    public function plan(int $userId, array $filters, int $page): array
    {
        [$from, $params, $order] = $this->filtersSql($userId, $filters);
        $select = 'SELECT r.*, w.term, w.translation, w.deck_id, d.title AS deck_title, DATEDIFF(r.due_date, CURDATE()) AS days_left';

        $total = (int) $this->value('SELECT COUNT(*) ' . $from, $params);
        $pages = max(1, (int) ceil($total / 15));
        $page = min($page, $pages);

        $params['limit'] = 15;
        $params['offset'] = ($page - 1) * 15;
        $items = $this->all($select . ' ' . $from . $order . ' LIMIT :limit OFFSET :offset', $params);

        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'perPage' => 15];
    }

    public function exportRows(int $userId, array $filters): \Generator
    {
        [$from, $params, $order] = $this->filtersSql($userId, $filters);
        $stmt = $this->run(
            'SELECT w.term, w.translation, d.title AS deck_title, r.stage, r.repetitions, r.interval_days,
                r.ease_factor, r.lapses, r.due_date, r.last_reviewed_at ' . $from . $order,
            $params
        );

        while ($row = $stmt->fetch()) {
            yield [
                $row['term'],
                $row['translation'],
                $row['deck_title'],
                self::STAGES[$row['stage']],
                $row['repetitions'],
                $row['interval_days'],
                $row['ease_factor'],
                $row['lapses'],
                fmt_date($row['due_date']),
                fmt_date($row['last_reviewed_at'], true),
            ];
        }
    }

    public function summary(int $userId): array
    {
        return $this->one(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(r.due_date < CURDATE()), 0) AS overdue,
                COALESCE(SUM(r.due_date <= CURDATE()), 0) AS due,
                COALESCE(SUM(r.due_date BETWEEN CURDATE() + INTERVAL 1 DAY AND CURDATE() + INTERVAL 7 DAY), 0) AS week,
                COALESCE(SUM(r.stage = 'learning'), 0) AS learning,
                COALESCE(SUM(r.stage = 'reviewing'), 0) AS reviewing,
                COALESCE(SUM(r.stage = 'mastered'), 0) AS mastered
             FROM reviews r JOIN words w ON w.id = r.word_id
             WHERE r.user_id = :uid AND w.archived_at IS NULL",
            ['uid' => $userId]
        ) ?? [];
    }

    public function forecast(int $userId, int $days = 7): array
    {
        $rows = $this->all(
            'SELECT GREATEST(DATEDIFF(r.due_date, CURDATE()), 0) AS d, COUNT(*) AS total
             FROM reviews r JOIN words w ON w.id = r.word_id
             WHERE r.user_id = :uid AND w.archived_at IS NULL AND r.due_date < CURDATE() + INTERVAL :days DAY
             GROUP BY d',
            ['uid' => $userId, 'days' => $days]
        );

        $result = array_fill(0, $days, 0);
        foreach ($rows as $row) {
            $result[(int) $row['d']] = (int) $row['total'];
        }
        return $result;
    }

    public function stateFor(int $userId, int $wordId): ?array
    {
        return $this->one(
            'SELECT * FROM reviews WHERE user_id = :uid AND word_id = :wid',
            ['uid' => $userId, 'wid' => $wordId]
        );
    }

    public function resetWord(int $userId, int $wordId): void
    {
        $this->run(
            "UPDATE reviews SET repetitions = 0, interval_days = 0, ease_factor = 2.50, stage = 'learning', due_date = CURDATE()
             WHERE user_id = :uid AND word_id = :wid",
            ['uid' => $userId, 'wid' => $wordId]
        );
    }
}
