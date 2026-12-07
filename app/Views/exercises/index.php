<?php

use App\Core\View;
use App\Models\Exercise;

$accuracy = (int) $stats['answers'] > 0 ? (int) round($stats['correct'] / $stats['answers'] * 100) : 0;
?>
<div class="page-head">
    <div>
        <h1>Mashqlar</h1>
        <p class="muted">Takrorlash vaqti kelgan so‘zlar birinchi navbatda, qolgan joyga yangi so‘zlar qo‘shiladi.</p>
    </div>
</div>

<?php if ($active): ?>
    <div class="alert alert--info alert--action">
        <span>Sizda tugallanmagan mashq bor.</span>
        <a class="btn btn--sm" href="<?= url('/exercises/' . $active['id']) ?>">Davom ettirish</a>
    </div>
<?php endif; ?>

<div class="exercise-start">
    <form method="post" action="<?= url('/exercises') ?>" class="card form" data-validate novalidate>
        <?= csrf_field() ?>
        <h2>Yangi mashq</h2>
        <div class="field">
            <label for="deck">Nimani mashq qilamiz?</label>
            <select id="deck" name="deck" required>
                <option value="due" <?= $selectedDeck === '' ? 'selected' : '' ?>>Muddati kelgan barcha so‘zlar (<?= (int) $summary['due'] ?> ta)</option>
                <optgroup label="To‘plam bo‘yicha">
                    <?php foreach ($decks as $d): ?>
                        <option value="<?= (int) $d['id'] ?>" <?= (string) $d['id'] === $selectedDeck ? 'selected' : '' ?>><?= e($d['title']) ?></option>
                    <?php endforeach; ?>
                </optgroup>
            </select>
        </div>
        <fieldset class="field">
            <legend>Mashq turi</legend>
            <div class="choice-row">
                <label class="choice">
                    <input type="radio" name="mode" value="cards" checked>
                    <span><b>Kartochkalar</b><small>So‘zni ko‘rib, tarjimani eslaysiz va o‘zingizni baholaysiz</small></span>
                </label>
                <label class="choice">
                    <input type="radio" name="mode" value="typing">
                    <span><b>Yozib javob berish</b><small>Tarjimaga qarab so‘zning o‘zini yozasiz, tizim tekshiradi</small></span>
                </label>
            </div>
        </fieldset>
        <div class="field">
            <label for="size">So‘zlar soni</label>
            <select id="size" name="size">
                <?php foreach (Exercise::SIZES as $size): ?>
                    <option <?= $size === 10 ? 'selected' : '' ?>><?= $size ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn--block btn--lg" type="submit">Boshlash</button>
    </form>

    <div class="tiles tiles--2">
        <div class="tile"><span class="tile__num"><?= (int) $summary['due'] ?></span><span>bugun takrorlash</span></div>
        <div class="tile"><span class="tile__num"><?= (int) $stats['streak'] ?></span><span>kun ketma-ket</span></div>
        <div class="tile"><span class="tile__num"><?= (int) $stats['runs'] ?></span><span>yakunlangan mashq</span></div>
        <div class="tile"><span class="tile__num"><?= $accuracy ?>%</span><span>to‘g‘ri javoblar</span></div>
    </div>
</div>

<section class="section">
    <div class="section__head">
        <h2>Mashqlar tarixi</h2>
        <form method="get" action="<?= url('/exercises') ?>" class="inline-filters" data-autosubmit>
            <label class="sr-only" for="status">Holat</label>
            <select id="status" name="status">
                <option value="">Barcha holatlar</option>
                <?php foreach (Exercise::STATUSES as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $key === $filters['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="sr-only" for="mode-filter">Tur</label>
            <select id="mode-filter" name="mode">
                <option value="">Barcha turlar</option>
                <?php foreach (Exercise::MODES as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $key === $filters['mode'] ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button class="btn btn--sm" type="submit">Ko‘rsatish</button></noscript>
        </form>
    </div>

    <?php if (!$history['items']): ?>
        <div class="empty"><p>Hali mashq bajarilmagan.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Sana</th><th>To‘plam</th><th class="hide-sm">Tur</th><th>Natija</th><th>Holat</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($history['items'] as $ex): ?>
                    <tr>
                        <td><?= e(fmt_date($ex['started_at'], true)) ?></td>
                        <td><?= e($ex['deck_title'] ?? 'Aralash takrorlash') ?></td>
                        <td class="hide-sm"><?= e(Exercise::MODES[$ex['mode']]) ?></td>
                        <td><?= (int) $ex['correct_items'] ?> / <?= (int) $ex['answered_items'] ?>
                            <span class="muted small">(<?= (int) $ex['total_items'] ?> dan)</span></td>
                        <td><span class="tag tag--status-<?= e($ex['status']) ?>"><?= e(Exercise::STATUSES[$ex['status']]) ?></span></td>
                        <td><a href="<?= url('/exercises/' . $ex['id']) ?>"><?= $ex['status'] === 'active' ? 'Davom' : 'Ko‘rish' ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php View::partial('pagination', ['result' => $history]); ?>
    <?php endif; ?>
</section>
