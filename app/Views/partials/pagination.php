<?php if ($result['pages'] > 1): ?>
    <?php
    $page = $result['page'];
    $from = max(1, $page - 2);
    $to = min($result['pages'], $page + 2);
    ?>
    <nav class="pagination" aria-label="Sahifalar">
        <?php if ($page > 1): ?>
            <a href="<?= e(qs(['page' => $page - 1])) ?>" rel="prev">← Oldingi</a>
        <?php endif; ?>

        <?php if ($from > 1): ?>
            <a href="<?= e(qs(['page' => 1])) ?>">1</a>
            <?php if ($from > 2): ?><span class="pagination__gap">…</span><?php endif; ?>
        <?php endif; ?>

        <?php for ($i = $from; $i <= $to; $i++): ?>
            <?php if ($i === $page): ?>
                <span aria-current="page"><?= $i ?></span>
            <?php else: ?>
                <a href="<?= e(qs(['page' => $i])) ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($to < $result['pages']): ?>
            <?php if ($to < $result['pages'] - 1): ?><span class="pagination__gap">…</span><?php endif; ?>
            <a href="<?= e(qs(['page' => $result['pages']])) ?>"><?= $result['pages'] ?></a>
        <?php endif; ?>

        <?php if ($page < $result['pages']): ?>
            <a href="<?= e(qs(['page' => $page + 1])) ?>" rel="next">Keyingi →</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
