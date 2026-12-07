<?php

use App\Core\View;
use App\Models\Deck;

$me = user();
?>
<div class="page-head">
    <div>
        <h1>To‘plamlar</h1>
        <p class="muted">Til va daraja bo‘yicha tuzilgan so‘zlar to‘plami.</p>
    </div>
    <?php if ($me): ?>
        <a class="btn" href="<?= url('/decks/create') ?>">+ Yangi to‘plam</a>
    <?php endif; ?>
</div>

<form class="filters" method="get" action="<?= url('/decks') ?>" role="search" data-autosubmit>
    <div class="field field--grow">
        <label for="q">Nomi yoki tavsifi</label>
        <input id="q" name="q" type="search" value="<?= e($filters['q']) ?>" maxlength="100"
               placeholder="Yozishni boshlang — kartochkalar darhol saralanadi" data-live-filter="#deck-grid">
    </div>
    <div class="field">
        <label for="language">Til</label>
        <select id="language" name="language">
            <option value="">Barchasi</option>
            <?php foreach (Deck::LANGUAGES as $code => $name): ?>
                <option value="<?= e($code) ?>" <?= $code === $filters['language'] ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="level">Daraja</label>
        <select id="level" name="level">
            <option value="">Barchasi</option>
            <?php foreach (Deck::LEVELS as $level): ?>
                <option <?= $level === $filters['level'] ? 'selected' : '' ?>><?= $level ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="sort">Saralash</label>
        <select id="sort" name="sort">
            <?php foreach (['created' => 'Yangilari', 'title' => 'Nomi', 'level' => 'Daraja', 'words' => 'So‘zlar soni'] as $key => $label): ?>
                <option value="<?= $key ?>" <?= $key === $filters['sort'] ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="dir">Tartib</label>
        <select id="dir" name="dir">
            <option value="desc" <?= $filters['dir'] !== 'asc' ? 'selected' : '' ?>>Kamayish</option>
            <option value="asc" <?= $filters['dir'] === 'asc' ? 'selected' : '' ?>>O‘sish</option>
        </select>
    </div>
    <?php if ($me): ?>
        <label class="check">
            <input type="checkbox" name="mine" value="1" <?= $filters['mine'] === '1' ? 'checked' : '' ?>>
            Faqat meniki
        </label>
    <?php endif; ?>
    <div class="filters__buttons">
        <button class="btn" type="submit">Qidirish</button>
        <a class="btn btn--ghost" href="<?= url('/decks') ?>">Tozalash</a>
    </div>
</form>

<p class="result-count">Topildi: <b><?= (int) $result['total'] ?></b> ta to‘plam</p>

<?php if (!$result['items']): ?>
    <div class="empty">
        <p>To‘plam topilmadi.</p>
        <?php if ($me): ?>
            <a class="btn" href="<?= url('/decks/create') ?>">O‘z to‘plamingizni yarating</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="grid grid--3" id="deck-grid">
        <?php foreach ($result['items'] as $deck): ?>
            <a class="deck-card" href="<?= url('/decks/' . $deck['id']) ?>" data-filter-text="<?= e(mb_strtolower($deck['title'] . ' ' . $deck['description'])) ?>">
                <span class="deck-card__lang"><?= e(strtoupper($deck['language'])) ?></span>
                <?php if ($deck['visibility'] === 'private'): ?>
                    <span class="tag tag--muted deck-card__private">shaxsiy</span>
                <?php endif; ?>
                <h2><?= e($deck['title']) ?></h2>
                <p class="muted"><?= e(mb_strimwidth($deck['description'] ?? '', 0, 120, '…')) ?></p>
                <span class="deck-card__meta">
                    <?= e(Deck::LANGUAGES[$deck['language']] ?? '') ?> · <?= e($deck['level']) ?> · <?= (int) $deck['words_count'] ?> ta so‘z
                </span>
                <span class="deck-card__owner"><?= e($deck['owner_name']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <p class="empty" id="deck-grid-empty" hidden>Bu sahifada mos to‘plam yo‘q. Enter tugmasini bosib, barcha sahifalardan qidiring.</p>
    <?php View::partial('pagination', ['result' => $result]); ?>
<?php endif; ?>
