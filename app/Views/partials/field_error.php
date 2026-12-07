<?php if (!empty($errors[$name])): ?>
    <p class="field__error" id="<?= e($name) ?>-error"><?= e($errors[$name]) ?></p>
<?php endif; ?>
