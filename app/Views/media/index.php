<?php use App\Core\View; ?>
<div class="page-head">
    <div>
        <h1>Fayllar</h1>
        <p class="muted">To‘plamlarga biriktirilgan rasmlar, PDF qo‘llanmalar va video darslar.</p>
    </div>
</div>

<form class="filters" method="get" action="<?= url('/media') ?>" role="search" data-autosubmit>
    <div class="field field--grow">
        <label for="q">Nomi bo‘yicha qidiruv</label>
        <input id="q" name="q" type="search" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="Masalan: talaffuz">
    </div>
    <div class="field">
        <label for="kind">Turi</label>
        <select id="kind" name="kind">
            <option value="">Barchasi</option>
            <?php foreach ($types as $key => $type): ?>
                <option value="<?= $key ?>" <?= $key === $filters['kind'] ? 'selected' : '' ?>><?= e($type['label']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filters__buttons">
        <button class="btn" type="submit">Qidirish</button>
    </div>
</form>

<?php if (!$result['items']): ?>
    <div class="empty">
        <p>Fayl topilmadi.</p>
        <p class="muted">Fayllar to‘plam sahifasida, “Fayllar” bo‘limi orqali yuklanadi.</p>
    </div>
<?php else: ?>
    <div class="grid grid--4">
        <?php foreach ($result['items'] as $file): ?>
            <article class="file-card">
                <a class="file-card__preview file-card__preview--<?= e($file['kind']) ?>" href="<?= url('/media/' . $file['id']) ?>" target="_blank" rel="noopener">
                    <?php if ($file['kind'] === 'image'): ?>
                        <img src="<?= url('/media/' . $file['id']) ?>" alt="<?= e($file['title']) ?>" loading="lazy">
                    <?php else: ?>
                        <span><?= $file['kind'] === 'pdf' ? 'PDF' : '▶ MP4' ?></span>
                    <?php endif; ?>
                </a>
                <h2><?= e($file['title']) ?></h2>
                <p class="muted small">
                    <a href="<?= url('/decks/' . $file['deck_id']) ?>"><?= e($file['deck_title']) ?></a> ·
                    <?= e(fmt_size((int) $file['size'])) ?>
                </p>
            </article>
        <?php endforeach; ?>
    </div>
    <?php View::partial('pagination', ['result' => $result]); ?>
<?php endif; ?>
