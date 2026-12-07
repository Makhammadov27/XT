<?php use App\Core\View; ?>
<section class="auth">
    <h1>Ro‘yxatdan o‘tish</h1>
    <p class="muted">Hisob ochilgach, ochiq to‘plamlar bilan mashq qilishingiz va o‘z so‘zlaringizni qo‘shishingiz mumkin.</p>

    <form method="post" action="<?= url('/register') ?>" class="form" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="name">Ism va familiya</label>
            <input id="name" name="name" value="<?= e($old['name'] ?? '') ?>" required minlength="2" maxlength="100" autocomplete="name">
            <?php View::partial('field_error', ['errors' => $errors, 'name' => 'name']); ?>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" required maxlength="150" autocomplete="email">
            <?php View::partial('field_error', ['errors' => $errors, 'name' => 'email']); ?>
        </div>
        <div class="field">
            <label for="password">Parol</label>
            <input id="password" name="password" type="password" required minlength="8" maxlength="72"
                   pattern="(?=.*[A-Za-zЀ-ӿ])(?=.*\d).+" data-msg-pattern="Parolda kamida bitta harf va bitta raqam bo‘lsin."
                   autocomplete="new-password" aria-describedby="password-hint">
            <p class="field__hint" id="password-hint">Kamida 8 belgi, harf va raqam aralash.</p>
            <?php View::partial('field_error', ['errors' => $errors, 'name' => 'password']); ?>
        </div>
        <div class="field">
            <label for="password_confirm">Parolni takrorlang</label>
            <input id="password_confirm" name="password_confirm" type="password" required data-match="password" autocomplete="new-password">
            <?php View::partial('field_error', ['errors' => $errors, 'name' => 'password_confirm']); ?>
        </div>
        <button class="btn btn--block" type="submit">Hisob yaratish</button>
    </form>

    <p class="auth__alt">Hisobingiz bormi? <a href="<?= url('/login') ?>">Kirish</a></p>
</section>
