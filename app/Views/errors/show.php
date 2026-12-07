<section class="empty-page">
    <p class="empty-page__code"><?= (int) $status ?></p>
    <h1><?= e($heading) ?></h1>
    <p class="muted"><?= e($text) ?></p>
    <div class="actions actions--center">
        <a class="btn" href="<?= url('/') ?>">Bosh sahifaga</a>
        <a class="btn btn--ghost" href="<?= url('/words') ?>">So‘zlar ro‘yxati</a>
    </div>
</section>
