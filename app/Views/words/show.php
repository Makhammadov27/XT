<?php

use App\Models\Deck;
use App\Models\Review;
use App\Models\Word;

$me = user();
?>
<nav class="crumbs" aria-label="Yo‘l">
    <a href="<?= url('/words') ?>">So‘zlar</a> /
    <a href="<?= url('/decks/' . $word['deck_id']) ?>"><?= e($word['deck_title']) ?></a> /
    <span><?= e($word['term']) ?></span>
</nav>

<div class="word-layout">
    <article class="word-card">
        <?php if ($word['archived_at']): ?>
            <p class="alert alert--info">Bu so‘z <?= e(fmt_date($word['archived_at'])) ?> da arxivga olingan va mashqlarda chiqmaydi.</p>
        <?php endif; ?>

        <div class="word-card__top">
            <span class="tag"><?= e(Deck::LANGUAGES[$word['language']] ?? $word['language']) ?> · <?= e($word['level']) ?></span>
            <span class="tag tag--soft"><?= e(Word::PARTS[$word['part_of_speech']]) ?></span>
        </div>

        <h1 class="word-card__term">
            <?= e($word['term']) ?>
            <button type="button" class="speak speak--lg" data-speak="<?= e($word['term']) ?>"
                    data-lang="<?= e(Deck::SPEECH_CODES[$word['language']] ?? 'en-US') ?>" aria-label="Talaffuzni eshitish" hidden>🔊</button>
        </h1>
        <?php if ($word['transcription']): ?>
            <p class="word-card__tr"><?= e($word['transcription']) ?></p>
        <?php endif; ?>
        <p class="word-card__translation"><?= e($word['translation']) ?></p>

        <?php if ($word['example']): ?>
            <blockquote class="example">
                <p><?= e($word['example']) ?></p>
                <?php if ($word['example_translation']): ?>
                    <footer><?= e($word['example_translation']) ?></footer>
                <?php endif; ?>
            </blockquote>
        <?php endif; ?>

        <p class="muted small">Qo‘shgan: <?= e($word['author_name']) ?> · <?= e(fmt_date($word['created_at'])) ?></p>

        <?php if ($canEdit): ?>
            <div class="actions">
                <a class="btn btn--ghost" href="<?= url('/words/' . $word['id'] . '/edit') ?>">Tahrirlash</a>
                <?php if ($word['archived_at']): ?>
                    <form method="post" action="<?= url('/words/' . $word['id'] . '/restore') ?>">
                        <?= csrf_field() ?>
                        <button class="btn" type="submit">Arxivdan qaytarish</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="<?= url('/words/' . $word['id'] . '/delete') ?>"
                          data-confirm="“<?= e($word['term']) ?>” so‘zini o‘chirasizmi? Takrorlash tarixi bo‘lsa, so‘z arxivga olinadi.">
                        <?= csrf_field() ?>
                        <button class="btn btn--danger" type="submit">O‘chirish</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </article>

    <aside class="panel">
        <h2>Mening natijam</h2>
        <?php if (!$me): ?>
            <p class="muted">Natijani kuzatish uchun <a href="<?= url('/login') ?>">tizimga kiring</a>.</p>
        <?php elseif (!$review): ?>
            <p>Bu so‘z hali mashqlarda chiqmagan.</p>
            <a class="btn btn--ghost btn--block" href="<?= url('/exercises', ['deck' => $word['deck_id']]) ?>">To‘plam bo‘yicha mashq</a>
        <?php else: ?>
            <?php $left = (int) floor((strtotime($review['due_date']) - strtotime('today')) / 86400); ?>
            <dl class="facts">
                <dt>Bosqich</dt><dd><?= e(Review::STAGES[$review['stage']]) ?></dd>
                <dt>Keyingi takrorlash</dt><dd><?= e(fmt_date($review['due_date'])) ?> (<?= e(days_label($left)) ?>)</dd>
                <dt>Oraliq</dt><dd><?= (int) $review['interval_days'] ?> kun</dd>
                <dt>Osonlik koeffitsiyenti</dt><dd><?= e($review['ease_factor']) ?></dd>
                <dt>Jami takrorlar</dt><dd><?= (int) $review['total_reviews'] ?></dd>
                <dt>Unutishlar</dt><dd><?= (int) $review['lapses'] ?></dd>
            </dl>
            <form method="post" action="<?= url('/words/' . $word['id'] . '/reset') ?>"
                  data-confirm="So‘z bo‘yicha natija noldan boshlanadi. Davom etamizmi?">
                <?= csrf_field() ?>
                <button class="btn btn--ghost btn--block" type="submit">Natijani qayta boshlash</button>
            </form>
        <?php endif; ?>
    </aside>
</div>
