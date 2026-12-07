<?php

use App\Core\View;
use App\Models\Word;

$action = $existing ? url('/words/' . $existing['id'] . '/update') : url('/words');
$err = fn (string $name) => View::partial('field_error', ['errors' => $errors, 'name' => $name]);
?>
<div class="page-head">
    <h1><?= $existing ? 'So‘zni tahrirlash' : 'Yangi so‘z' ?></h1>
</div>

<form method="post" action="<?= $action ?>" class="form form--wide card" data-validate novalidate>
    <?= csrf_field() ?>

    <div class="form-grid">
        <div class="field">
            <label for="deck_id">To‘plam <span class="req">*</span></label>
            <select id="deck_id" name="deck_id" required>
                <option value="">— tanlang —</option>
                <?php foreach ($decks as $d): ?>
                    <option value="<?= (int) $d['id'] ?>" <?= (string) $d['id'] === (string) ($word['deck_id'] ?? '') ? 'selected' : '' ?>>
                        <?= e($d['title']) ?> (<?= e(strtoupper($d['language'])) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?php $err('deck_id'); ?>
        </div>

        <div class="field">
            <label for="part_of_speech">So‘z turkumi <span class="req">*</span></label>
            <select id="part_of_speech" name="part_of_speech" required>
                <?php foreach (Word::PARTS as $code => $name): ?>
                    <option value="<?= e($code) ?>" <?= $code === ($word['part_of_speech'] ?? '') ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
            <?php $err('part_of_speech'); ?>
        </div>

        <div class="field">
            <label for="term">So‘z yoki ibora <span class="req">*</span></label>
            <input id="term" name="term" value="<?= e($word['term'] ?? '') ?>" required maxlength="120" data-counter>
            <p class="field__hint">Nemis tilida otlarni artikl bilan yozing: <i>der Hund</i>.</p>
            <?php $err('term'); ?>
        </div>

        <div class="field">
            <label for="transcription">Transkripsiya</label>
            <input id="transcription" name="transcription" value="<?= e($word['transcription'] ?? '') ?>" maxlength="120" placeholder="/ˈweð.ər/">
            <?php $err('transcription'); ?>
        </div>

        <div class="field field--full">
            <label for="translation">Tarjima <span class="req">*</span></label>
            <input id="translation" name="translation" value="<?= e($word['translation'] ?? '') ?>" required maxlength="200" data-counter>
            <?php $err('translation'); ?>
        </div>

        <div class="field field--full">
            <label for="example">Misol gap</label>
            <textarea id="example" name="example" rows="2" minlength="3" maxlength="500" data-counter><?= e($word['example'] ?? '') ?></textarea>
            <?php $err('example'); ?>
        </div>

        <div class="field field--full">
            <label for="example_translation">Misol tarjimasi</label>
            <textarea id="example_translation" name="example_translation" rows="2" minlength="3" maxlength="500"
                      data-requires="example" data-msg-requires="Tarjima berilgan bo‘lsa, misolning o‘zini ham yozing."><?= e($word['example_translation'] ?? '') ?></textarea>
            <?php $err('example_translation'); ?>
        </div>
    </div>

    <div class="actions">
        <button class="btn" type="submit">Saqlash</button>
        <?php if (!$existing): ?>
            <button class="btn btn--ghost" type="submit" name="next" value="more">Saqlash va yana qo‘shish</button>
        <?php endif; ?>
        <a class="btn btn--ghost" href="<?= $existing ? url('/words/' . $existing['id']) : url('/words') ?>">Bekor qilish</a>
    </div>
</form>
