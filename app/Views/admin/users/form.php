<?php

use App\Core\View;
use App\Models\User;

$action = $existing ? url('/admin/users/' . $existing['id'] . '/update') : url('/admin/users');
$err = fn (string $name) => View::partial('field_error', ['errors' => $errors, 'name' => $name]);
?>
<nav class="crumbs" aria-label="Yo‘l"><a href="<?= url('/admin/users') ?>">Foydalanuvchilar</a> / <span><?= $existing ? e($existing['name']) : 'Yangi' ?></span></nav>

<div class="page-head">
    <h1><?= $existing ? 'Foydalanuvchini tahrirlash' : 'Yangi foydalanuvchi' ?></h1>
</div>

<form method="post" action="<?= $action ?>" class="form form--wide card" data-validate novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field">
            <label for="name">Ism</label>
            <input id="name" name="name" value="<?= e($user['name'] ?? '') ?>" required minlength="2" maxlength="100">
            <?php $err('name'); ?>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= e($user['email'] ?? '') ?>" required maxlength="150">
            <?php $err('email'); ?>
        </div>
        <div class="field">
            <label for="role">Rol</label>
            <select id="role" name="role" required>
                <?php foreach (User::ROLES as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $key === ($user['role'] ?? '') ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?php $err('role'); ?>
        </div>
        <div class="field">
            <label for="daily_goal">Kunlik maqsad</label>
            <input id="daily_goal" name="daily_goal" type="number" min="5" max="100" value="<?= e($user['daily_goal'] ?? 10) ?>" required>
            <?php $err('daily_goal'); ?>
        </div>
        <div class="field">
            <label for="password"><?= $existing ? 'Yangi parol (ixtiyoriy)' : 'Boshlang‘ich parol' ?></label>
            <input id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" <?= $existing ? '' : 'required' ?>>
            <?php $err('password'); ?>
        </div>
        <div class="field">
            <span class="label">Holat</span>
            <label class="check">
                <input type="checkbox" name="is_active" value="1" <?= !empty($user['is_active']) ? 'checked' : '' ?>>
                Hisob faol
            </label>
            <?php $err('is_active'); ?>
        </div>
    </div>
    <div class="actions">
        <button class="btn" type="submit">Saqlash</button>
        <a class="btn btn--ghost" href="<?= url('/admin/users') ?>">Bekor qilish</a>
    </div>
</form>
