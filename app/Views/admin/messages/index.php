<?php

use App\Core\View;

$statusLabels = ['sent' => 'pochtaga yuborildi', 'failed' => 'pochta xatosi', 'pending' => 'kutilmoqda'];
?>
<div class="page-head">
    <div>
        <h1>Aloqa xabarlari</h1>
        <p class="muted">Aloqa shaklidan kelgan xabarlar. Pochta ishlamagan holatda ham xabar shu yerda saqlanadi.</p>
    </div>
</div>

<form class="filters" method="get" action="<?= url('/admin/messages') ?>" role="search" data-autosubmit>
    <div class="field field--grow">
        <label for="q">Qidiruv</label>
        <input id="q" name="q" type="search" value="<?= e($filters['q']) ?>" maxlength="100">
    </div>
    <div class="field">
        <label for="status">Holat</label>
        <select id="status" name="status">
            <option value="">Barchasi</option>
            <option value="unread" <?= $filters['status'] === 'unread' ? 'selected' : '' ?>>O‘qilmagan</option>
            <?php foreach ($statusLabels as $key => $label): ?>
                <option value="<?= $key ?>" <?= $key === $filters['status'] ? 'selected' : '' ?>><?= e(ucfirst($label)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filters__buttons"><button class="btn" type="submit">Ko‘rsatish</button></div>
</form>

<?php if (!$result['items']): ?>
    <div class="empty"><p>Xabar yo‘q.</p></div>
<?php endif; ?>

<div class="messages">
    <?php foreach ($result['items'] as $m): ?>
        <article class="message<?= $m['is_read'] ? '' : ' message--unread' ?>">
            <header>
                <b><?= e($m['name']) ?></b>
                <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>
                <span class="muted small"><?= e(fmt_date($m['created_at'], true)) ?></span>
                <span class="tag <?= $m['mail_status'] === 'failed' ? 'tag--warn' : 'tag--soft' ?>" title="<?= e($m['mail_error'] ?? '') ?>">
                    <?= e($statusLabels[$m['mail_status']]) ?>
                </span>
            </header>
            <p><?= nl2br(e($m['body'])) ?></p>
            <?php if (!$m['is_read']): ?>
                <form method="post" action="<?= url('/admin/messages/' . $m['id'] . '/read') ?>">
                    <?= csrf_field() ?>
                    <button class="linklike" type="submit">O‘qildi deb belgilash</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
<?php View::partial('pagination', ['result' => $result]); ?>
