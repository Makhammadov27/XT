<?php

namespace App\Models;

use App\Core\Database;
use App\Core\Model;
use DomainException;
use PDO;

class Exercise extends Model
{
    public const MODES = [
        'cards' => 'Kartochkalar',
        'typing' => 'Yozib javob berish',
    ];

    public const STATUSES = [
        'active' => 'Davom etmoqda',
        'finished' => 'Yakunlangan',
        'abandoned' => 'To‘xtatilgan',
    ];

    public const SIZES = [5, 10, 15, 20];

    public function active(int $userId): ?array
    {
        return $this->one(
            "SELECT id FROM exercises WHERE user_id = :uid AND status = 'active' ORDER BY id DESC LIMIT 1",
            ['uid' => $userId]
        );
    }

    public function start(array $user, ?int $deckId, string $mode, int $size): array
    {
        return Database::transaction(function (PDO $pdo) use ($user, $deckId, $mode, $size) {
            $uid = (int) $user['id'];
            $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE')->execute([$uid]);

            $running = $this->active($uid);
            if ($running) {
                return ['id' => (int) $running['id'], 'resumed' => true];
            }

            $params = ['uid' => $uid, 'limit' => $size];
            $visible = Deck::visibleSql($user, $params);
            $deckSql = '';
            if ($deckId !== null) {
                $deckSql = ' AND w.deck_id = :deck';
                $params['deck'] = $deckId;
            }

            $ids = $this->run(
                "SELECT w.id FROM reviews r
                 JOIN words w ON w.id = r.word_id
                 JOIN decks d ON d.id = w.deck_id
                 WHERE r.user_id = :uid AND r.due_date <= CURDATE() AND w.archived_at IS NULL AND $visible $deckSql
                 ORDER BY r.due_date, r.ease_factor
                 LIMIT :limit",
                $params
            )->fetchAll(PDO::FETCH_COLUMN);

            if ($deckId !== null && count($ids) < $size) {
                $fresh = $this->run(
                    'SELECT w.id FROM words w
                     LEFT JOIN reviews r ON r.word_id = w.id AND r.user_id = :uid
                     WHERE w.deck_id = :deck AND w.archived_at IS NULL AND r.id IS NULL
                     ORDER BY w.id LIMIT :limit',
                    ['uid' => $uid, 'deck' => $deckId, 'limit' => $size - count($ids)]
                )->fetchAll(PDO::FETCH_COLUMN);
                $ids = array_merge($ids, $fresh);
            }

            if (!$ids) {
                throw new DomainException($this->nothingToReview($uid, $deckId));
            }

            shuffle($ids);

            $exerciseId = $this->insert(
                'INSERT INTO exercises (user_id, deck_id, mode, total_items) VALUES (:uid, :deck, :mode, :total)',
                ['uid' => $uid, 'deck' => $deckId, 'mode' => $mode, 'total' => count($ids)]
            );

            $stmt = $pdo->prepare('INSERT INTO exercise_items (exercise_id, word_id, position) VALUES (?, ?, ?)');
            foreach ($ids as $i => $wordId) {
                $stmt->execute([$exerciseId, (int) $wordId, $i + 1]);
            }

            return ['id' => $exerciseId, 'resumed' => false];
        });
    }

    private function nothingToReview(int $userId, ?int $deckId): string
    {
        $params = ['uid' => $userId];
        $deckSql = '';
        if ($deckId !== null) {
            $deckSql = ' AND w.deck_id = :deck';
            $params['deck'] = $deckId;
        }

        $next = $this->value(
            "SELECT MIN(r.due_date) FROM reviews r JOIN words w ON w.id = r.word_id
             WHERE r.user_id = :uid AND w.archived_at IS NULL $deckSql",
            $params
        );

        if ($next) {
            return 'Hozircha takrorlash vaqti kelgan so‘z yo‘q. Keyingi takrorlash: ' . fmt_date($next) . '.';
        }
        return 'Bu to‘plamda mashq uchun so‘z topilmadi.';
    }

    public function find(int $id, int $userId): ?array
    {
        return $this->one(
            'SELECT e.*, d.title AS deck_title, d.language
             FROM exercises e LEFT JOIN decks d ON d.id = e.deck_id
             WHERE e.id = :id AND e.user_id = :uid',
            ['id' => $id, 'uid' => $userId]
        );
    }

    public function current(int $exerciseId, int $userId): ?array
    {
        return $this->one(
            'SELECT i.id AS item_id, i.position, w.id AS word_id, w.term, w.translation, w.transcription,
                w.part_of_speech, w.example, w.example_translation, d.language,
                r.repetitions, r.interval_days, r.ease_factor
             FROM exercise_items i
             JOIN words w ON w.id = i.word_id
             JOIN decks d ON d.id = w.deck_id
             LEFT JOIN reviews r ON r.word_id = w.id AND r.user_id = :uid
             WHERE i.exercise_id = :ex AND i.answered_at IS NULL
             ORDER BY i.position LIMIT 1',
            ['uid' => $userId, 'ex' => $exerciseId]
        );
    }

    public function items(int $exerciseId): array
    {
        return $this->all(
            'SELECT i.*, w.term, w.translation FROM exercise_items i
             JOIN words w ON w.id = i.word_id
             WHERE i.exercise_id = :ex ORDER BY i.position',
            ['ex' => $exerciseId]
        );
    }

    public static function grade(string $given, string $expected): int
    {
        $given = self::normalize($given);
        $expected = self::normalize($expected);

        if ($given === '') {
            return 1;
        }
        if ($given === $expected || $given === self::stripArticle($expected)) {
            return 4;
        }
        if (mb_strlen($expected) >= 5 && levenshtein($given, $expected) <= 1) {
            return 3;
        }
        return 1;
    }

    private static function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = preg_replace('/[.,!?;:"«»]+/u', '', $text);
        return preg_replace('/\s+/u', ' ', trim($text));
    }

    private static function stripArticle(string $text): string
    {
        return preg_replace('/^(der|die|das|the|a|an|to|le|la|les|el)\s+/u', '', $text);
    }

    public function answer(int $exerciseId, int $userId, int $itemId, int $quality, ?string $given): array
    {
        return Database::transaction(function (PDO $pdo) use ($exerciseId, $userId, $itemId, $quality, $given) {
            $exercise = $this->one(
                'SELECT * FROM exercises WHERE id = :id AND user_id = :uid FOR UPDATE',
                ['id' => $exerciseId, 'uid' => $userId]
            );
            if (!$exercise) {
                throw new DomainException('Mashq topilmadi.');
            }
            if ($exercise['status'] !== 'active') {
                throw new DomainException('Bu mashq allaqachon yakunlangan.');
            }

            $item = $this->one(
                'SELECT i.*, w.term, w.transcription FROM exercise_items i JOIN words w ON w.id = i.word_id
                 WHERE i.id = :item AND i.exercise_id = :ex FOR UPDATE',
                ['item' => $itemId, 'ex' => $exerciseId]
            );
            if (!$item) {
                throw new DomainException('Savol bu mashqqa tegishli emas.');
            }
            if ($item['answered_at'] !== null) {
                throw new DomainException('Bu so‘zga javob allaqachon qabul qilingan.');
            }

            if ($exercise['mode'] === 'typing') {
                $quality = self::grade((string) $given, $item['term']);
                if ($quality < 3 && $item['transcription']) {
                    $quality = max($quality, self::grade((string) $given, trim($item['transcription'], '/[] ')));
                }
            }
            $correct = $quality >= 3;

            $state = $this->one(
                'SELECT * FROM reviews WHERE user_id = :uid AND word_id = :wid FOR UPDATE',
                ['uid' => $userId, 'wid' => (int) $item['word_id']]
            );
            $next = Review::next($state, $quality);

            $this->run(
                'INSERT INTO reviews (user_id, word_id, repetitions, interval_days, ease_factor, lapses, total_reviews,
                    last_quality, stage, due_date, last_reviewed_at)
                 VALUES (:uid, :wid, :reps, :interval, :ease, :lapses, 1, :quality, :stage, :due, NOW())
                 ON DUPLICATE KEY UPDATE repetitions = VALUES(repetitions), interval_days = VALUES(interval_days),
                    ease_factor = VALUES(ease_factor), lapses = VALUES(lapses), total_reviews = total_reviews + 1,
                    last_quality = VALUES(last_quality), stage = VALUES(stage), due_date = VALUES(due_date),
                    last_reviewed_at = NOW()',
                [
                    'uid' => $userId,
                    'wid' => (int) $item['word_id'],
                    'reps' => $next['repetitions'],
                    'interval' => $next['interval_days'],
                    'ease' => (string) $next['ease_factor'],
                    'lapses' => $next['lapses'],
                    'quality' => $quality,
                    'stage' => $next['stage'],
                    'due' => $next['due_date'],
                ]
            );

            $this->run(
                'UPDATE exercise_items SET given_answer = :given, quality = :quality, is_correct = :correct,
                    next_due = :due, answered_at = NOW() WHERE id = :id',
                [
                    'given' => $given !== null ? mb_substr($given, 0, 200) : null,
                    'quality' => $quality,
                    'correct' => (int) $correct,
                    'due' => $next['due_date'],
                    'id' => $itemId,
                ]
            );

            $answered = (int) $exercise['answered_items'] + 1;
            $finished = $answered >= (int) $exercise['total_items'];
            $this->run(
                "UPDATE exercises SET answered_items = :answered, correct_items = correct_items + :correct,
                    status = :status, finished_at = :finished WHERE id = :id",
                [
                    'answered' => $answered,
                    'correct' => (int) $correct,
                    'status' => $finished ? 'finished' : 'active',
                    'finished' => $finished ? date('Y-m-d H:i:s') : null,
                    'id' => $exerciseId,
                ]
            );

            return [
                'correct' => $correct,
                'quality' => $quality,
                'term' => $item['term'],
                'interval' => $next['interval_days'],
                'finished' => $finished,
            ];
        });
    }

    public function abandon(int $id, int $userId): bool
    {
        return $this->run(
            "UPDATE exercises SET status = 'abandoned', finished_at = NOW()
             WHERE id = :id AND user_id = :uid AND status = 'active'",
            ['id' => $id, 'uid' => $userId]
        )->rowCount() > 0;
    }

    public function history(int $userId, array $f, int $page): array
    {
        $params = ['uid' => $userId];
        $where = ['e.user_id = :uid'];

        if (isset(self::STATUSES[$f['status']])) {
            $where[] = 'e.status = :status';
            $params['status'] = $f['status'];
        }
        if (isset(self::MODES[$f['mode']])) {
            $where[] = 'e.mode = :mode';
            $params['mode'] = $f['mode'];
        }

        $from = 'FROM exercises e LEFT JOIN decks d ON d.id = e.deck_id WHERE ' . implode(' AND ', $where);
        return $this->paginate('SELECT e.*, d.title AS deck_title', $from . ' ORDER BY e.started_at DESC', $params, $page, 10);
    }

    public function stats(int $userId): array
    {
        $row = $this->one(
            "SELECT COUNT(*) AS runs, COALESCE(SUM(answered_items), 0) AS answers, COALESCE(SUM(correct_items), 0) AS correct,
                COALESCE(SUM(DATE(started_at) = CURDATE()), 0) AS today_runs
             FROM exercises WHERE user_id = :uid AND status <> 'active'",
            ['uid' => $userId]
        ) ?? [];

        $row['today_answers'] = (int) $this->value(
            'SELECT COUNT(*) FROM exercise_items i JOIN exercises e ON e.id = i.exercise_id
             WHERE e.user_id = :uid AND DATE(i.answered_at) = CURDATE()',
            ['uid' => $userId]
        );

        $days = $this->run(
            'SELECT DISTINCT DATE(i.answered_at) AS day FROM exercise_items i JOIN exercises e ON e.id = i.exercise_id
             WHERE e.user_id = :uid AND i.answered_at IS NOT NULL ORDER BY day DESC LIMIT 60',
            ['uid' => $userId]
        )->fetchAll(PDO::FETCH_COLUMN);

        $streak = 0;
        $cursor = new \DateTimeImmutable('today');
        if ($days && $days[0] !== $cursor->format('Y-m-d')) {
            $cursor = $cursor->modify('-1 day');
        }
        foreach ($days as $day) {
            if ($day !== $cursor->format('Y-m-d')) {
                break;
            }
            $streak++;
            $cursor = $cursor->modify('-1 day');
        }
        $row['streak'] = $streak;

        return $row;
    }
}
