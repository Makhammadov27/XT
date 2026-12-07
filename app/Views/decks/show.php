<?php

use App\Models\Deck;
use App\Models\Exercise;
use App\Models\Word;

$me = user();
$speech = Deck::SPEECH_CODES[$deck['language']] ?? 'en-US';
?>
<nav class="crumbs" aria-label="Yo‘l">
    <a href="<?= url('/decks') ?>">To‘plamlar</a> / <span><?= e($deck['title']) ?></span>
</nav>

<header class="deck-head">
    <div>
        <div class="deck-head__tags">
            <span class="tag"><?= e(Deck::LANGUAGES[$deck['language']] ?? $deck['language']) ?></span>
            <span class="tag tag--soft"><?= e($deck['level']) ?></span>
            <span class="tag <?= $deck['visibility'] === 'public' ? 'tag--new' : 'tag--muted' ?>">
                <?= $deck['visibility'] === 'public' ? 'ochiq' : 'shaxsiy' ?>
            </span>
        </div>
        <h1><?= e($deck['title']) ?></h1>
        <?php if ($deck['description']): ?>
            <p class="lead"><?= nl2br(e($deck['description'])) ?></p>
        <?php endif; ?>
        <p class="muted small">Muallif: <?= e($deck['owner_name']) ?> · <?= (int) $deck['words_count'] ?> ta faol so‘z</p>
    </div>

    <?php if ($canEdit): ?>
        <div class="actions">
            <a class="btn" href="<?= url('/words/create', ['deck' => $deck['id']]) ?>">+ So‘z</a>
            <a class="btn btn--ghost" href="<?= url('/decks/' . $deck['id'] . '/edit') ?>">Tahrirlash</a>
            <form method="post" action="<?= url('/decks/' . $deck['id'] . '/delete') ?>"
                  data-confirm="“<?= e($deck['title']) ?>” to‘plamini o‘chirasizmi? Biriktirilgan fayllar ham o‘chadi.">
                <?= csrf_field() ?>
                <button class="btn btn--danger" type="submit">O‘chirish</button>
            </form>
        </div>
    <?php endif; ?>
</header>

<div class="deck-layout">
    <section>
        <div class="section__head">
            <h2>So‘zlar</h2>
            <input type="search" class="input-sm" placeholder="Ro‘yxatdan izlash" aria-label="So‘zlar ichidan izlash" data-live-filter="#deck-words">
        </div>

        <?php if (!$words): ?>
            <div class="empty">
                <p>To‘plamda hali so‘z yo‘q.</p>
                <?php if ($canEdit): ?><a class="btn" href="<?= url('/words/create', ['deck' => $deck['id']]) ?>">Birinchi so‘zni qo‘shing</a><?php endif; ?>
            </div>
        <?php else: ?>
            <ul class="word-list" id="deck-words">
                <?php foreach ($words as $w): ?>
                    <li class="word-row<?= $w['archived_at'] ? ' word-row--archived' : '' ?>" data-filter-text="<?= e(mb_strtolower($w['term'] . ' ' . $w['translation'])) ?>">
                        <button type="button" class="speak" data-speak="<?= e($w['term']) ?>" data-lang="<?= e($speech) ?>" aria-label="Talaffuz" hidden>🔊</button>
                        <a class="term" href="<?= url('/words/' . $w['id']) ?>"><?= e($w['term']) ?></a>
                        <span class="word-row__tr"><?= e($w['translation']) ?></span>
                        <span class="word-row__meta">
                            <?php if ($w['archived_at']): ?>
                                <span class="tag tag--muted">arxiv</span>
                            <?php elseif ($w['due_date']): ?>
                                <?php $left = (int) floor((strtotime($w['due_date']) - strtotime('today')) / 86400); ?>
                                <span class="tag <?= $left <= 0 ? 'tag--warn' : 'tag--soft' ?>"><?= e(days_label($left)) ?></span>
                            <?php elseif ($me): ?>
                                <span class="tag tag--new">yangi</span>
                            <?php else: ?>
                                <span class="tag tag--soft"><?= e(Word::PARTS[$w['part_of_speech']]) ?></span>
                            <?php endif; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="empty" id="deck-words-empty" hidden>Mos so‘z topilmadi.</p>
        <?php endif; ?>
    </section>

    <aside class="stack">
        <div class="panel">
            <h2>Mashq qilish</h2>
            <?php if (!$me): ?>
                <p class="muted">Mashq va takrorlash rejasi uchun <a href="<?= url('/login') ?>">tizimga kiring</a>.</p>
            <?php else: ?>
                <?php
                $total = (int) ($progress['total'] ?? 0);
                $started = (int) ($progress['started'] ?? 0);
                $mastered = (int) ($progress['mastered'] ?? 0);
                $percent = $total ? (int) round($started / $total * 100) : 0;
                ?>
                <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $percent ?>">
                    <span style="width: <?= $percent ?>%"></span>
                </div>
                <p class="small muted">
                    <?= $started ?> / <?= $total ?> so‘z boshlangan · <?= $mastered ?> ta yodlangan ·
                    bugun <?= (int) ($progress['due'] ?? 0) ?> ta takrorlash
                </p>
                <form method="post" action="<?= url('/exercises') ?>" class="form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="deck" value="<?= (int) $deck['id'] ?>">
                    <div class="field">
                        <label for="mode">Mashq turi</label>
                        <select id="mode" name="mode">
                            <?php foreach (Exercise::MODES as $key => $label): ?>
                                <option value="<?= $key ?>"><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="size">So‘zlar soni</label>
                        <select id="size" name="size">
                            <?php foreach (Exercise::SIZES as $size): ?>
                                <option <?= $size === 10 ? 'selected' : '' ?>><?= $size ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn--block" type="submit" <?= $total ? '' : 'disabled' ?>>Boshlash</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="panel" id="files">
            <h2>Fayllar</h2>
            <?php if (!$media): ?>
                <p class="muted small">Bu to‘plamga hali fayl biriktirilmagan.</p>
            <?php endif; ?>

            <?php foreach ($media as $file): ?>
                <figure class="media-item">
                    <?php if ($file['kind'] === 'image'): ?>
                        <img src="<?= url('/media/' . $file['id']) ?>" alt="<?= e($file['title']) ?>" loading="lazy">
                    <?php elseif ($file['kind'] === 'video'): ?>
                        <video controls preload="metadata" src="<?= url('/media/' . $file['id']) ?>"></video>
                    <?php else: ?>
                        <a class="media-item__pdf" href="<?= url('/media/' . $file['id']) ?>" target="_blank" rel="noopener">PDF</a>
                    <?php endif; ?>
                    <figcaption>
                        <span><?= e($file['title']) ?></span>
                        <span class="muted small"><?= e(fmt_size((int) $file['size'])) ?> ·
                            <a href="<?= url('/media/' . $file['id'], ['download' => 1]) ?>">yuklab olish</a></span>
                        <?php if ($canEdit): ?>
                            <span class="media-item__tools">
                                <a href="<?= url('/media/' . $file['id'] . '/edit') ?>">almashtirish</a>
                                <form method="post" action="<?= url('/media/' . $file['id'] . '/delete') ?>" data-confirm="Fayl olib tashlansinmi?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="linklike linklike--danger">olib tashlash</button>
                                </form>
                            </span>
                        <?php endif; ?>
                    </figcaption>
                </figure>
            <?php endforeach; ?>

            <?php if ($canEdit): ?>
                <form method="post" action="<?= url('/decks/' . $deck['id'] . '/media') ?>" enctype="multipart/form-data"
                      class="form upload" data-validate novalidate>
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="file-title">Fayl nomi</label>
                        <input id="file-title" name="title" required minlength="3" maxlength="150" placeholder="Masalan: Talaffuz bo‘yicha video">
                    </div>
                    <div class="field">
                        <label for="file">Fayl</label>
                        <input id="file" name="file" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf,.mp4" data-max-sizes='<?= e(json_encode(array_map(fn ($t) => ['ext' => $t['ext'], 'max' => $t['max']], $uploadTypes))) ?>'>
                        <p class="field__hint">Rasm (JPG, PNG, WEBP) — 2 MB, PDF — 5 MB, MP4 video — 20 MB gacha.</p>
                    </div>
                    <button class="btn btn--ghost btn--block" type="submit">Yuklash</button>
                </form>
            <?php endif; ?>
        </div>
    </aside>
</div>
