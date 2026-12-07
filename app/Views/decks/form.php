<?php

use App\Core\View;
use App\Models\Deck;

$action = $existing ? url('/decks/' . $existing['id'] . '/update') : url('/decks');
$err = fn (string $name) => View::partial('field_error', ['errors' => $errors, 'name' => $name]);
?>
<div class="page-head">
    <h1><?= $existing ? 'To‘plamni tahrirlash' : 'Yangi to‘plam' ?></h1>
</div>

<form method="post" action="<?= $action ?>" class="form form--wide card" data-validate novalidate>
    <?= csrf_field() ?>

    <div class="form-grid">
        <div class="field field--full">
            <label for="title">Nomi <span class="req">*</span></label>
            <input id="title" name="title" value="<?= e($deck['title'] ?? '') ?>" required minlength="3" maxlength="120" data-counter>
            <?php $err('title'); ?>
        </div>

        <div class="field">
            <label for="language">Til <span class="req">*</span></label>
            <select id="language" name="language" required>
                <?php foreach (Deck::LANGUAGES as $code => $name): ?>
                    <option value="<?= e($code) ?>" <?= $code === ($deck['language'] ?? '') ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
            <?php $err('language'); ?>
        </div>

        <div class="field">
            <label for="level">Daraja <span class="req">*</span></label>
            <select id="level" name="level" required>
                <?php foreach (Deck::LEVELS as $level): ?>
                    <option <?= $level === ($deck['level'] ?? '') ? 'selected' : '' ?>><?= $level ?></option>
                <?php endforeach; ?>
            </select>
            <?php $err('level'); ?>
        </div>

        <div class="field field--full">
            <label for="description">Tavsif</label>
            <textarea id="description" name="description" rows="4" maxlength="1000" data-counter><?= e($deck['description'] ?? '') ?></textarea>
            <?php $err('description'); ?>
        </div>

        <fieldset class="field field--full">
            <legend>Kimlar ko‘ra oladi?</legend>
            <label class="check">
                <input type="radio" name="visibility" value="private" <?= ($deck['visibility'] ?? 'private') === 'private' ? 'checked' : '' ?>>
                Faqat men
            </label>
            <?php if ($canPublish): ?>
                <label class="check">
                    <input type="radio" name="visibility" value="public" <?= ($deck['visibility'] ?? '') === 'public' ? 'checked' : '' ?>>
                    Hamma (ochiq to‘plam)
                </label>
            <?php else: ?>
                <p class="field__hint">Ochiq to‘plamlarni muharrirlar tayyorlaydi. Sizning to‘plamingiz faqat sizga ko‘rinadi.</p>
            <?php endif; ?>
            <?php $err('visibility'); ?>
        </fieldset>
    </div>

    <div class="actions">
        <button class="btn" type="submit">Saqlash</button>
        <a class="btn btn--ghost" href="<?= $existing ? url('/decks/' . $existing['id']) : url('/decks') ?>">Bekor qilish</a>
    </div>
</form>
