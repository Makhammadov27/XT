<?php

use App\Models\Exercise;
use App\Models\Review;

$answered = (int) $exercise['answered_items'];
$score = $answered ? (int) round($exercise['correct_items'] / $answered * 100) : 0;
?>
<div class="page-head">
    <div>
        <h1>Mashq natijasi</h1>
        <p class="muted">
            <?= e($exercise['deck_title'] ?? 'Aralash takrorlash') ?> · <?= e(Exercise::MODES[$exercise['mode']]) ?> ·
            <?= e(fmt_date($exercise['started_at'], true)) ?>
        </p>
    </div>
    <span class="tag tag--status-<?= e($exercise['status']) ?>"><?= e(Exercise::STATUSES[$exercise['status']]) ?></span>
</div>

<div class="result-head">
    <div class="ring" style="--p: <?= $score ?>">
        <span><?= $score ?>%</span>
    </div>
    <div>
        <p class="lead"><b><?= (int) $exercise['correct_items'] ?></b> ta to‘g‘ri, <?= $answered ?> ta javob, jami <?= (int) $exercise['total_items'] ?> ta so‘z.</p>
        <p class="muted">Har bir so‘zning keyingi takrorlash sanasi pastda ko‘rsatilgan.</p>
        <div class="actions">
            <a class="btn" href="<?= url('/exercises', $exercise['deck_id'] ? ['deck' => $exercise['deck_id']] : []) ?>">Yana mashq</a>
            <a class="btn btn--ghost" href="<?= url('/reviews') ?>">Takrorlash rejasi</a>
        </div>
    </div>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
        <tr><th>#</th><th>So‘z</th><th>Tarjima</th><?php if ($exercise['mode'] === 'typing'): ?><th>Javobingiz</th><?php endif; ?><th>Baho</th><th>Keyingi sana</th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr class="<?= $it['answered_at'] === null ? 'row-muted' : '' ?>">
                <td><?= (int) $it['position'] ?></td>
                <td><a href="<?= url('/words/' . $it['word_id']) ?>"><?= e($it['term']) ?></a></td>
                <td><?= e($it['translation']) ?></td>
                <?php if ($exercise['mode'] === 'typing'): ?>
                    <td><?= $it['given_answer'] !== null && $it['given_answer'] !== '' ? e($it['given_answer']) : '<span class="muted">—</span>' ?></td>
                <?php endif; ?>
                <td>
                    <?php if ($it['answered_at'] === null): ?>
                        <span class="muted">javob berilmagan</span>
                    <?php else: ?>
                        <span class="tag <?= $it['is_correct'] ? 'tag--new' : 'tag--warn' ?>"><?= e(Review::QUALITY[(int) $it['quality']] ?? $it['quality']) ?></span>
                    <?php endif; ?>
                </td>
                <td><?= e(fmt_date($it['next_due'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
