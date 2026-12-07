<?php

use App\Core\View;

$err = fn (string $name) => View::partial('field_error', ['errors' => $errors, 'name' => $name]);
?>
<div class="contact">
    <div>
        <h1>Aloqa</h1>
        <p class="lead">Yangi til uchun to‘plam kerakmi, xato topdingizmi yoki taklifingiz bormi? Yozing.</p>
        <dl class="facts">
            <dt>Manzil</dt><dd>Andijon shahri</dd>
            <dt>Ish vaqti</dt><dd>Dushanba–juma, 9:00–18:00</dd>
            <dt>Javob muddati</dt><dd>1–2 ish kuni</dd>
        </dl>
    </div>

    <form method="post" action="<?= url('/contact') ?>" class="form card" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="name">Ismingiz</label>
            <input id="name" name="name" value="<?= e($old['name']) ?>" required minlength="2" maxlength="100" autocomplete="name">
            <?php $err('name'); ?>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= e($old['email']) ?>" required maxlength="150" autocomplete="email">
            <?php $err('email'); ?>
        </div>
        <div class="field">
            <label for="body">Xabar</label>
            <textarea id="body" name="body" rows="6" required minlength="10" maxlength="3000" data-counter><?= e($old['body']) ?></textarea>
            <?php $err('body'); ?>
        </div>
        <button class="btn btn--block" type="submit">Yuborish</button>
    </form>
</div>
