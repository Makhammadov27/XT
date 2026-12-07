<?php

use App\Core\View;
use App\Models\User;
?>
<div class="page-head">
    <div>
        <h1>Foydalanuvchilar</h1>
        <p class="muted">Hisoblar, rollar va faollik holati.</p>
    </div>
    <a class="btn" href="<?= url('/admin/users/create') ?>">+ Yangi hisob</a>
</div>

<form class="filters" method="get" action="<?= url('/admin/users') ?>" role="search" data-autosubmit>
    <div class="field field--grow">
        <label for="q">Ism yoki email</label>
        <input id="q" name="q" type="search" value="<?= e($filters['q']) ?>" maxlength="100">
    </div>
    <div class="field">
        <label for="role">Rol</label>
        <select id="role" name="role">
            <option value="">Barchasi</option>
            <?php foreach (User::ROLES as $key => $label): ?>
                <option value="<?= $key ?>" <?= $key === $filters['role'] ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filters__buttons"><button class="btn" type="submit">Qidirish</button></div>
</form>

<div class="table-wrap">
    <table class="table">
        <thead>
        <tr><th>Ism</th><th class="hide-sm">Email</th><th>Rol</th><th class="hide-sm">Rejadagi so‘zlar</th><th class="hide-sm">Oxirgi kirish</th><th>Holat</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($result['items'] as $u): ?>
            <tr>
                <td><?= e($u['name']) ?></td>
                <td class="hide-sm"><?= e($u['email']) ?></td>
                <td><span class="tag tag--role-<?= e($u['role']) ?>"><?= e($u['role_name']) ?></span></td>
                <td class="hide-sm"><?= (int) $u['words_learning'] ?></td>
                <td class="hide-sm"><?= e(fmt_date($u['last_login_at'], true)) ?></td>
                <td><?= $u['is_active'] ? '<span class="tag tag--new">faol</span>' : '<span class="tag tag--warn">bloklangan</span>' ?></td>
                <td><a href="<?= url('/admin/users/' . $u['id'] . '/edit') ?>">Tahrirlash</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php View::partial('pagination', ['result' => $result]); ?>
