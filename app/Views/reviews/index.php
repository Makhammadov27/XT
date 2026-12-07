<?php

use App\Core\View;
use App\Models\Review;

$max = max(1, ...$forecast);
$dayNames = ['Yak', 'Dush', 'Sesh', 'Chor', 'Pay', 'Jum', 'Shan'];
?>
<div class="page-head">
    <div>
        <h1>Takrorlash rejasi</h1>
        <p class="muted">Har bir so‘zning keyingi takrorlash sanasi javoblaringiz asosida hisoblanadi.</p>
    </div>
    <div class="actions">
        <a class="btn btn--ghost" href="<?= url('/reviews/export') . e(qs(['page' => null])) ?>">CSV yuklab olish</a>
        <?php if ((int) $summary['due'] > 0): ?>
            <form method="post" action="<?= url('/exercises') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="deck" value="due">
                <input type="hidden" name="mode" value="cards">
                <input type="hidden" name="size" value="<?= (int) $summary['due'] > 10 ? 20 : 10 ?>">
                <button class="btn" type="submit">Hozir takrorlash (<?= (int) $summary['due'] ?>)</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="tiles">
    <a class="tile tile--warn" href="<?= url('/reviews', ['when' => 'overdue']) ?>"><span class="tile__num"><?= (int) $summary['overdue'] ?></span><span>kechikkan</span></a>
    <a class="tile" href="<?= url('/reviews', ['when' => 'today']) ?>"><span class="tile__num"><?= (int) $summary['due'] ?></span><span>bugun (kechikkanlar bilan)</span></a>
    <a class="tile" href="<?= url('/reviews', ['when' => 'week']) ?>"><span class="tile__num"><?= (int) $summary['week'] ?></span><span>keyingi 7 kunda</span></a>
    <a class="tile tile--ok" href="<?= url('/reviews', ['stage' => 'mastered']) ?>"><span class="tile__num"><?= (int) $summary['mastered'] ?></span><span>yodlangan</span></a>
</div>

<section class="panel forecast" aria-labelledby="forecast-title">
    <h2 id="forecast-title">Haftalik yuklama</h2>
    <ol class="bars">
        <?php foreach ($forecast as $i => $count): ?>
            <?php $ts = strtotime("+$i day"); ?>
            <li>
                <span class="bars__value"><?= $count ?></span>
                <span class="bars__bar" style="height: <?= (int) round($count / $max * 100) ?>%"></span>
                <span class="bars__label"><?= $i === 0 ? 'Bugun' : $dayNames[(int) date('w', $ts)] ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
</section>

<form class="filters" method="get" action="<?= url('/reviews') ?>" role="search" data-autosubmit>
    <div class="field field--grow">
        <label for="q">So‘z</label>
        <input id="q" name="q" type="search" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="So‘z yoki tarjima">
    </div>
    <div class="field">
        <label for="deck">To‘plam</label>
        <select id="deck" name="deck">
            <option value="">Barchasi</option>
            <?php foreach ($decks as $d): ?>
                <option value="<?= (int) $d['id'] ?>" <?= (string) $d['id'] === $filters['deck'] ? 'selected' : '' ?>><?= e($d['title']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="stage">Bosqich</label>
        <select id="stage" name="stage">
            <option value="">Barchasi</option>
            <?php foreach (Review::STAGES as $key => $label): ?>
                <option value="<?= $key ?>" <?= $key === $filters['stage'] ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="when">Muddat</label>
        <select id="when" name="when">
            <?php foreach (['' => 'Istalgan', 'overdue' => 'Kechikkan', 'today' => 'Bugungacha', 'week' => '7 kun ichida', 'later' => 'Keyinroq'] as $key => $label): ?>
                <option value="<?= $key ?>" <?= $key === $filters['when'] ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
    <input type="hidden" name="dir" value="<?= e($filters['dir']) ?>">
    <div class="filters__buttons">
        <button class="btn" type="submit">Ko‘rsatish</button>
        <a class="btn btn--ghost" href="<?= url('/reviews') ?>">Tozalash</a>
    </div>
</form>

<p class="result-count">Rejada: <b><?= (int) $result['total'] ?></b> ta so‘z</p>

<?php if (!$result['items']): ?>
    <div class="empty">
        <p>Bu shartlarga mos so‘z yo‘q.</p>
        <p class="muted">Rejaga so‘z mashq paytida birinchi javobdan keyin qo‘shiladi.</p>
        <a class="btn" href="<?= url('/exercises') ?>">Mashqqa o‘tish</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th><?= sort_link('term', 'So‘z', $filters['sort'], $filters['dir']) ?></th>
                <th class="hide-sm">To‘plam</th>
                <th>Bosqich</th>
                <th class="hide-sm"><?= sort_link('interval', 'Oraliq', $filters['sort'], $filters['dir']) ?></th>
                <th class="hide-sm"><?= sort_link('ease', 'Koeffitsiyent', $filters['sort'], $filters['dir']) ?></th>
                <th><?= sort_link('due', 'Keyingi sana', $filters['sort'], $filters['dir']) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($result['items'] as $r): ?>
                <tr>
                    <td><a href="<?= url('/words/' . $r['word_id']) ?>" class="term"><?= e($r['term']) ?></a>
                        <span class="muted small"><?= e($r['translation']) ?></span></td>
                    <td class="hide-sm"><?= e($r['deck_title']) ?></td>
                    <td><span class="tag tag--stage-<?= e($r['stage']) ?>"><?= e(Review::STAGES[$r['stage']]) ?></span></td>
                    <td class="hide-sm"><?= (int) $r['interval_days'] ?> kun</td>
                    <td class="hide-sm"><?= e($r['ease_factor']) ?></td>
                    <td>
                        <?= e(fmt_date($r['due_date'])) ?>
                        <span class="small <?= (int) $r['days_left'] <= 0 ? 'text-warn' : 'muted' ?>"><?= e(days_label((int) $r['days_left'])) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php View::partial('pagination', ['result' => $result]); ?>
<?php endif; ?>
