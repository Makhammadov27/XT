<?php

use App\Models\Review;
use App\Models\Word;

$done = (int) $exercise['answered_items'];
$total = (int) $exercise['total_items'];
$percent = $total ? (int) round($done / $total * 100) : 0;
?>
<div class="play">
    <div class="play__top">
        <a href="<?= url('/exercises') ?>" class="muted">← Mashqlar</a>
        <span class="play__title"><?= e($exercise['deck_title'] ?? 'Aralash takrorlash') ?></span>
        <form method="post" action="<?= url('/exercises/' . $exercise['id'] . '/abandon') ?>"
              data-confirm="Mashqni to‘xtatamizmi? Javob berilgan so‘zlar saqlanadi.">
            <?= csrf_field() ?>
            <button type="submit" class="linklike">To‘xtatish</button>
        </form>
    </div>

    <div class="progress progress--thin" role="progressbar" aria-label="Mashq jarayoni"
         aria-valuemin="0" aria-valuemax="<?= $total ?>" aria-valuenow="<?= $done ?>">
        <span style="width: <?= $percent ?>%"></span>
    </div>
    <p class="play__count"><?= $done + 1 ?> / <?= $total ?></p>

    <?php if (!$item): ?>
        <div class="empty"><p>Savollar tugadi. Sahifani yangilang.</p></div>
    <?php elseif ($exercise['mode'] === 'cards'): ?>
        <article class="study-card" data-study-card>
            <div class="study-card__front">
                <span class="tag tag--soft"><?= e(Word::PARTS[$item['part_of_speech']]) ?></span>
                <h1 class="study-card__term">
                    <?= e($item['term']) ?>
                    <button type="button" class="speak speak--lg" data-speak="<?= e($item['term']) ?>" data-lang="<?= e($speech) ?>"
                            aria-label="Talaffuzni eshitish" hidden>🔊</button>
                </h1>
                <?php if ($item['transcription']): ?><p class="muted"><?= e($item['transcription']) ?></p><?php endif; ?>
                <button type="button" class="btn btn--ghost reveal-btn" data-reveal hidden>Javobni ko‘rsatish <kbd>Probel</kbd></button>
            </div>

            <div class="study-card__back" data-back>
                <p class="study-card__translation"><?= e($item['translation']) ?></p>
                <?php if ($item['example']): ?>
                    <blockquote class="example">
                        <p><?= e($item['example']) ?></p>
                        <?php if ($item['example_translation']): ?><footer><?= e($item['example_translation']) ?></footer><?php endif; ?>
                    </blockquote>
                <?php endif; ?>

                <form method="post" action="<?= url('/exercises/' . $exercise['id'] . '/answer') ?>" class="grade"
                      data-sm2 data-reps="<?= (int) $item['repetitions'] ?>" data-interval="<?= (int) $item['interval_days'] ?>"
                      data-ease="<?= e($item['ease_factor'] ?? '2.50') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                    <p class="grade__q">So‘zni qanchalik oson esladingiz?</p>
                    <div class="grade__buttons">
                        <?php $key = 1; foreach (Review::QUALITY as $q => $label): ?>
                            <button type="submit" name="quality" value="<?= $q ?>" class="grade__btn grade__btn--q<?= $q ?>" data-key="<?= $key++ ?>">
                                <span><?= e($label) ?></span>
                                <small data-preview></small>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <p class="muted small hide-sm">Klaviatura: <kbd>1</kbd>–<kbd>4</kbd> baho tanlash</p>
                </form>
            </div>
        </article>
    <?php else: ?>
        <article class="study-card">
            <div class="study-card__front">
                <span class="tag tag--soft"><?= e(Word::PARTS[$item['part_of_speech']]) ?></span>
                <p class="muted">Tarjimasi:</p>
                <h1 class="study-card__term"><?= e($item['translation']) ?></h1>
                <?php if ($item['example_translation']): ?>
                    <p class="muted">“<?= e($item['example_translation']) ?>”</p>
                <?php endif; ?>
            </div>
            <form method="post" action="<?= url('/exercises/' . $exercise['id'] . '/answer') ?>" class="form typing">
                <?= csrf_field() ?>
                <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                <label for="answer">So‘zni chet tilida yozing</label>
                <input id="answer" name="answer" maxlength="200" autocomplete="off" autocapitalize="off" spellcheck="false" autofocus
                       placeholder="<?= e(mb_substr($item['term'], 0, 1)) ?>… (<?= mb_strlen($item['term']) ?> ta belgi)">
                <div class="actions">
                    <button class="btn" type="submit">Tekshirish</button>
                    <button class="btn btn--ghost" type="submit" name="answer" value="" formnovalidate>Bilmayman</button>
                </div>
            </form>
        </article>
    <?php endif; ?>
</div>
