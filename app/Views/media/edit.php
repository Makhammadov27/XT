<?php $type = $types[$file['kind']]; ?>
<nav class="crumbs" aria-label="Yo‘l">
    <a href="<?= url('/decks/' . $file['deck_id']) ?>"><?= e($file['deck_title']) ?></a> / <span>Faylni almashtirish</span>
</nav>

<div class="page-head">
    <h1>Faylni almashtirish</h1>
</div>

<?php if ($error): ?>
    <div class="alert alert--error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= url('/media/' . $file['id'] . '/update') ?>" enctype="multipart/form-data"
      class="form card" data-validate novalidate>
    <?= csrf_field() ?>
    <p class="muted small">
        Hozirgi fayl: <b><?= e($file['original_name']) ?></b> (<?= e(fmt_size((int) $file['size'])) ?>) ·
        <a href="<?= url('/media/' . $file['id']) ?>" target="_blank" rel="noopener">ochish</a>
    </p>
    <div class="field">
        <label for="title">Nomi</label>
        <input id="title" name="title" value="<?= e($file['title']) ?>" required minlength="3" maxlength="150">
    </div>
    <div class="field">
        <label for="file">Yangi fayl (ixtiyoriy)</label>
        <input id="file" name="file" type="file" accept=".<?= e(implode(',.', $type['ext'])) ?>"
               data-max-sizes='<?= e(json_encode([['ext' => $type['ext'], 'max' => $type['max']]])) ?>'>
        <p class="field__hint">Faqat shu turdagi fayl: <?= e($type['label']) ?>, <?= e(fmt_size($type['max'])) ?> gacha.</p>
    </div>
    <div class="actions">
        <button class="btn" type="submit">Saqlash</button>
        <a class="btn btn--ghost" href="<?= url('/decks/' . $file['deck_id'] . '#files') ?>">Bekor qilish</a>
    </div>
</form>
