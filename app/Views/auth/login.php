<section class="auth">
    <h1>Kirish</h1>
    <p class="muted">Takrorlash rejangizni davom ettirish uchun hisobingizga kiring.</p>

    <?php if ($error): ?>
        <div class="alert alert--error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= url('/login') ?>" class="form" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= e($email) ?>" required maxlength="150" autocomplete="email">
        </div>
        <div class="field">
            <label for="password">Parol</label>
            <input id="password" name="password" type="password" required maxlength="72" autocomplete="current-password">
        </div>
        <button class="btn btn--block" type="submit">Kirish</button>
    </form>

    <p class="auth__alt">Hisobingiz yo‘qmi? <a href="<?= url('/register') ?>">Ro‘yxatdan o‘ting</a></p>
</section>
