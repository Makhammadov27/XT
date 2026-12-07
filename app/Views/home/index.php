<?php use App\Models\Deck; ?>
<section class="hero">
    <div class="hero__text">
        <p class="eyebrow">Oraliqli takrorlash usuli</p>
        <h1>So‘zni unutishingizdan bir kun oldin eslatamiz</h1>
        <p class="lead">
            Takror har bir javobingizga qarab so‘zni qachon qayta ko‘rsatishni hisoblaydi.
            Oson so‘zlar kamroq, qiyinlari tez-tez chiqadi — shu tarzda kuniga 10 daqiqa yetarli bo‘ladi.
        </p>
        <div class="actions">
            <?php if (user()): ?>
                <a class="btn btn--lg" href="<?= url('/exercises') ?>">Mashqni boshlash</a>
                <a class="btn btn--lg btn--ghost" href="<?= url('/reviews') ?>">Bugungi reja</a>
            <?php else: ?>
                <a class="btn btn--lg" href="<?= url('/register') ?>">Bepul boshlash</a>
                <a class="btn btn--lg btn--ghost" href="<?= url('/decks') ?>">To‘plamlarni ko‘rish</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero__demo">
        <button type="button" class="flip" data-flip aria-pressed="false">
            <span class="flip__face flip__front">
                <span class="tag">Ingliz tili · A1</span>
                <span class="flip__word">weather</span>
                <span class="muted">/ˈweð.ər/</span>
                <span class="flip__hint">Bosing — tarjimasi chiqadi</span>
            </span>
            <span class="flip__face flip__back">
                <span class="tag">Tarjima</span>
                <span class="flip__word">ob-havo</span>
                <span class="muted">The weather is cold today.</span>
            </span>
        </button>
        <ol class="interval-line" aria-label="Takrorlash oraliqlari namunasi">
            <li><b>1</b> kun</li>
            <li><b>6</b> kun</li>
            <li><b>15</b> kun</li>
            <li><b>38</b> kun</li>
        </ol>
    </div>
</section>

<section class="stats-strip" aria-label="Raqamlarda">
    <div><strong><?= (int) $counts['words'] ?></strong><span>ochiq so‘z</span></div>
    <div><strong><?= (int) $counts['decks'] ?></strong><span>to‘plam</span></div>
    <div><strong><?= (int) $counts['languages'] ?></strong><span>til</span></div>
    <div><strong><?= (int) $counts['answers'] ?></strong><span>berilgan javob</span></div>
</section>

<section class="section">
    <h2>Qanday ishlaydi?</h2>
    <div class="steps">
        <article class="step">
            <span class="step__num">1</span>
            <h3>To‘plam tanlang</h3>
            <p>Tayyor to‘plamlardan birini oling yoki kitob va filmlardan yozib olgan so‘zlaringizdan o‘zingiznikini yarating.</p>
        </article>
        <article class="step">
            <span class="step__num">2</span>
            <h3>Javobingizni baholang</h3>
            <p>Kartochkani ochib, so‘zni qanchalik oson eslaganingizni belgilang yoki tarjimasini yozib tekshiring.</p>
        </article>
        <article class="step">
            <span class="step__num">3</span>
            <h3>Rejaga amal qiling</h3>
            <p>Tizim keyingi takrorlash sanasini o‘zi qo‘yadi. Siz faqat bugungi ro‘yxatni bajarasiz.</p>
        </article>
    </div>
</section>

<?php if ($decks): ?>
    <section class="section">
        <div class="section__head">
            <h2>Mashhur to‘plamlar</h2>
            <a href="<?= url('/decks') ?>">Barchasi →</a>
        </div>
        <div class="grid grid--3">
            <?php foreach ($decks as $deck): ?>
                <a class="deck-card" href="<?= url('/decks/' . $deck['id']) ?>">
                    <span class="deck-card__lang"><?= e(strtoupper($deck['language'])) ?></span>
                    <h3><?= e($deck['title']) ?></h3>
                    <p class="muted"><?= e(mb_strimwidth($deck['description'] ?? '', 0, 110, '…')) ?></p>
                    <span class="deck-card__meta">
                        <?= e(Deck::LANGUAGES[$deck['language']] ?? '') ?> · <?= e($deck['level']) ?> · <?= (int) $deck['words_count'] ?> ta so‘z
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
