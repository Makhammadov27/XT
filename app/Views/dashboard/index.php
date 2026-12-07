<?php

use App\Models\Deck;

$goal = (int) $user['daily_goal'];
$todayDone = (int) $stats['today_answers'];
$goalPercent = $goal ? min(100, (int) round($todayDone / $goal * 100)) : 0;
$max = max(1, ...$forecast);
$hour = (int) date('G');
$greeting = $hour < 11 ? 'Xayrli tong' : ($hour < 18 ? 'Xayrli kun' : 'Xayrli kech');
?>
<div class="page-head">
    <div>
        <h1><?= e($greeting) ?>, <?= e(explode(' ', $user['name'])[0]) ?>!</h1>
        <p class="muted"><?= e($user['role_name']) ?> · kunlik maqsad: <?= $goal ?> ta javob</p>
    </div>
    <a class="btn btn--lg" href="<?= url('/exercises') ?>">Mashqni boshlash</a>
</div>

<div class="dash">
    <section class="panel goal">
        <div class="ring" style="--p: <?= $goalPercent ?>"><span><?= $todayDone ?>/<?= $goal ?></span></div>
        <div>
            <h2>Bugungi maqsad</h2>
            <p class="muted">
                <?php if ($goalPercent >= 100): ?>
                    Maqsad bajarildi. Ertaga yana davom etamiz!
                <?php else: ?>
                    Yana <?= max(0, $goal - $todayDone) ?> ta javob qoldi.
                <?php endif; ?>
            </p>
            <p><b><?= (int) $stats['streak'] ?></b> kun ketma-ket shug‘ullanyapsiz.</p>
        </div>
    </section>

    <div class="tiles tiles--2">
        <a class="tile tile--warn" href="<?= url('/reviews', ['when' => 'today']) ?>"><span class="tile__num"><?= (int) $summary['due'] ?></span><span>bugun takrorlash</span></a>
        <a class="tile" href="<?= url('/reviews', ['stage' => 'learning']) ?>"><span class="tile__num"><?= (int) $summary['learning'] ?></span><span>o‘rganilmoqda</span></a>
        <a class="tile" href="<?= url('/reviews', ['stage' => 'reviewing']) ?>"><span class="tile__num"><?= (int) $summary['reviewing'] ?></span><span>takrorlanmoqda</span></a>
        <a class="tile tile--ok" href="<?= url('/reviews', ['stage' => 'mastered']) ?>"><span class="tile__num"><?= (int) $summary['mastered'] ?></span><span>yodlangan</span></a>
    </div>
</div>

<section class="panel forecast">
    <h2>7 kunlik takrorlash prognozi</h2>
    <ol class="bars">
        <?php foreach ($forecast as $i => $count): ?>
            <li>
                <span class="bars__value"><?= $count ?></span>
                <span class="bars__bar" style="height: <?= (int) round($count / $max * 100) ?>%"></span>
                <span class="bars__label"><?= $i === 0 ? 'Bugun' : date('d.m', strtotime("+$i day")) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
</section>

<?php if (isset($admin)): ?>
    <section class="section">
        <h2>Tizim holati</h2>
        <div class="tiles">
            <a class="tile" href="<?= url('/admin/users') ?>"><span class="tile__num"><?= (int) $admin['users'] ?></span><span>foydalanuvchi</span></a>
            <a class="tile" href="<?= url('/decks') ?>"><span class="tile__num"><?= (int) $admin['decks'] ?></span><span>to‘plam</span></a>
            <a class="tile" href="<?= url('/words') ?>"><span class="tile__num"><?= (int) $admin['words'] ?></span><span>faol so‘z</span></a>
            <a class="tile <?= $unread ? 'tile--warn' : '' ?>" href="<?= url('/admin/messages', ['status' => 'unread']) ?>"><span class="tile__num"><?= (int) $unread ?></span><span>o‘qilmagan xabar</span></a>
        </div>
    </section>
<?php endif; ?>

<section class="section">
    <div class="section__head">
        <h2>Mening to‘plamlarim</h2>
        <a href="<?= url('/decks/create') ?>">+ Yangi to‘plam</a>
    </div>
    <?php if (!$myDecks): ?>
        <div class="empty">
            <p>Hali shaxsiy to‘plam yaratmagansiz.</p>
            <p class="muted">Kitob yoki seriallardan yozib olgan so‘zlaringizni bitta to‘plamga jamlang.</p>
        </div>
    <?php else: ?>
        <div class="grid grid--3">
            <?php foreach ($myDecks as $deck): ?>
                <a class="deck-card" href="<?= url('/decks/' . $deck['id']) ?>">
                    <span class="deck-card__lang"><?= e(strtoupper($deck['language'])) ?></span>
                    <h3><?= e($deck['title']) ?></h3>
                    <span class="deck-card__meta"><?= e(Deck::LANGUAGES[$deck['language']] ?? '') ?> · <?= e($deck['level']) ?> · <?= (int) $deck['words_count'] ?> ta so‘z</span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
