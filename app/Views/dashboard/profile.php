<?php

use App\Core\View;

$err = fn (string $name) => View::partial('field_error', ['errors' => $errors, 'name' => $name]);
?>
<div class="page-head">
    <h1>Profil</h1>
</div>

<form method="post" action="<?= url('/profile') ?>" class="form card" data-validate novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="email">Email</label>
        <input id="email" value="<?= e(user()['email']) ?>" disabled>
    </div>
    <div class="field">
        <label for="name">Ism</label>
        <input id="name" name="name" value="<?= e($old['name']) ?>" required minlength="2" maxlength="100">
        <?php $err('name'); ?>
    </div>
    <div class="field">
        <label for="daily_goal">Kunlik maqsad (javoblar soni)</label>
        <input id="daily_goal" name="daily_goal" type="number" min="5" max="100" step="1" value="<?= e($old['daily_goal']) ?>" required>
        <?php $err('daily_goal'); ?>
    </div>

    <fieldset class="field">
        <legend>Parolni almashtirish</legend>
        <p class="field__hint">O‘zgartirmasangiz, bo‘sh qoldiring.</p>
        <div class="field">
            <label for="current_password">Joriy parol</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" data-required-with="password">
            <?php $err('current_password'); ?>
        </div>
        <div class="field">
            <label for="password">Yangi parol</label>
            <input id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password">
            <?php $err('password'); ?>
        </div>
    </fieldset>

    <button class="btn" type="submit">Saqlash</button>
</form>
