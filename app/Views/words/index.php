<?php

use App\Core\View;
use App\Models\Deck;
use App\Models\Word;

$me = user();
?>
<div class="page-head">
    <div>
        <h1>So‘zlar</h1>
        <p class="muted">Barcha ochiq to‘plamlar<?= $me ? ' va shaxsiy to‘plamlaringiz' : '' ?>dagi so‘zlar.</p>
    </div>
    <div class="actions">
        <a class="btn btn--ghost" href="<?= url('/words/export') . e(qs(['page' => null])) ?>">CSV yuklab olish</a>
        <?php if ($me): ?>
            <a class="btn" href="<?= url('/words/create') ?>">+ So‘z qo‘shish</a>
        <?php endif; ?>
    </div>
</div>

<form class="filters" method="get" action="<?= url('/words') ?>" role="search" data-autosubmit>
    <div class="field field--grow suggest">
        <label for="q">Qidiruv</label>
        <input id="q" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="So‘z, tarjima yoki misol"
               maxlength="100" autocomplete="off" data-suggest="<?= url('/words/suggest') ?>" data-target="<?= url('/words') ?>">
        <ul class="suggest__list" role="listbox" hidden></ul>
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
        <label for="language">Til</label>
        <select id="language" name="language">
            <option value="">Barchasi</option>
            <?php foreach (Deck::LANGUAGES as $code => $name): ?>
                <option value="<?= e($code) ?>" <?= $code === $filters['language'] ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="pos">So‘z turkumi</label>
        <select id="pos" name="pos">
            <option value="">Barchasi</option>
            <?php foreach (Word::PARTS as $code => $name): ?>
                <option value="<?= e($code) ?>" <?= $code === $filters['pos'] ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($me): ?>
        <label class="check">
            <input type="checkbox" name="archived" value="1" <?= $filters['archived'] === '1' ? 'checked' : '' ?>>
            Arxiv
        </label>
    <?php endif; ?>
    <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
    <input type="hidden" name="dir" value="<?= e($filters['dir']) ?>">
    <div class="filters__buttons">
        <button class="btn" type="submit">Qidirish</button>
        <a class="btn btn--ghost" href="<?= url('/words') ?>">Tozalash</a>
    </div>
</form>

<p class="result-count">Topildi: <b><?= (int) $result['total'] ?></b> ta so‘z</p>

<?php if (!$result['items']): ?>
    <div class="empty">
        <p>Bu shartlarga mos so‘z topilmadi.</p>
        <p class="muted">Qidiruv so‘zini qisqartirib yoki filtrlarni olib tashlab ko‘ring.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th scope="col"><?= sort_link('term', 'So‘z', $filters['sort'], $filters['dir']) ?></th>
                <th scope="col"><?= sort_link('translation', 'Tarjima', $filters['sort'], $filters['dir']) ?></th>
                <th scope="col" class="hide-sm">Turkum</th>
                <th scope="col" class="hide-sm"><?= sort_link('deck', 'To‘plam', $filters['sort'], $filters['dir']) ?></th>
                <?php if ($me): ?>
                    <th scope="col"><?= sort_link('due', 'Takrorlash', $filters['sort'], $filters['dir']) ?></th>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($result['items'] as $w): ?>
                <tr>
                    <td>
                        <button type="button" class="speak" data-speak="<?= e($w['term']) ?>"
                                data-lang="<?= e(Deck::SPEECH_CODES[$w['language']] ?? 'en-US') ?>" aria-label="“<?= e($w['term']) ?>” talaffuzi" hidden>🔊</button>
                        <a href="<?= url('/words/' . $w['id']) ?>" class="term"><?= e($w['term']) ?></a>
                        <?php if ($w['transcription']): ?><span class="muted small hide-sm"><?= e($w['transcription']) ?></span><?php endif; ?>
                    </td>
                    <td><?= e($w['translation']) ?></td>
                    <td class="hide-sm"><span class="tag tag--soft"><?= e(Word::PARTS[$w['part_of_speech']] ?? '') ?></span></td>
                    <td class="hide-sm"><a href="<?= url('/decks/' . $w['deck_id']) ?>"><?= e($w['deck_title']) ?></a></td>
                    <?php if ($me): ?>
                        <td>
                            <?php if ($w['archived_at']): ?>
                                <span class="tag tag--muted">arxivda</span>
                            <?php elseif ($w['due_date']): ?>
                                <?php $left = (int) floor((strtotime($w['due_date']) - strtotime('today')) / 86400); ?>
                                <span class="tag <?= $left <= 0 ? 'tag--warn' : 'tag--soft' ?>"><?= e(days_label($left)) ?></span>
                            <?php else: ?>
                                <span class="tag tag--new">yangi</span>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php View::partial('pagination', ['result' => $result]); ?>
<?php endif; ?>
