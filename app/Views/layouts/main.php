<?php

use App\Core\Auth;
use App\Core\Session;
use App\Core\Url;

$me = Auth::user();
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$here = '/' . trim(substr($uri, strlen(Url::base())), '/');
$active = fn (string $prefix) => str_starts_with($here, $prefix) ? ' aria-current="page"' : '';
$fullTitle = $title ? $title . ' · Takror' : 'Takror';
?>
<!DOCTYPE html>
<html lang="uz" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($fullTitle) ?></title>
    <?php if ($description): ?>
        <meta name="description" content="<?= e($description) ?>">
    <?php endif; ?>
    <?php if ($noindex): ?>
        <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <meta property="og:title" content="<?= e($fullTitle) ?>">
    <meta name="theme-color" content="#14532d">
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <script>document.documentElement.classList.replace('no-js', 'js');</script>
    <script src="<?= asset('js/app.js') ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Asosiy qismga o‘tish</a>

<header class="topbar">
    <div class="wrap topbar__row">
        <a class="brand" href="<?= url('/') ?>">
            <span class="brand__mark" aria-hidden="true">T</span>
            <span>Takror</span>
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
            <span class="nav-toggle__bar" aria-hidden="true"></span>
            <span class="sr-only">Menyuni ochish</span>
        </button>

        <div class="nav" id="site-nav">
            <nav class="nav__links" aria-label="Asosiy menyu">
                <a href="<?= url('/words') ?>"<?= $active('/words') ?>>So‘zlar</a>
                <a href="<?= url('/decks') ?>"<?= $active('/decks') ?>>To‘plamlar</a>
                <?php if ($me): ?>
                    <a href="<?= url('/exercises') ?>"<?= $active('/exercises') ?>>Mashqlar</a>
                    <a href="<?= url('/reviews') ?>"<?= $active('/reviews') ?>>Takrorlash rejasi</a>
                <?php endif; ?>
                <a href="<?= url('/media') ?>"<?= $active('/media') ?>>Fayllar</a>
                <a href="<?= url('/contact') ?>"<?= $active('/contact') ?>>Aloqa</a>
            </nav>

            <div class="nav__account">
                <?php if ($me): ?>
                    <details class="dropdown">
                        <summary>
                            <span class="avatar" aria-hidden="true"><?= e(mb_substr($me['name'], 0, 1)) ?></span>
                            <span class="dropdown__name"><?= e($me['name']) ?></span>
                        </summary>
                        <div class="dropdown__menu">
                            <span class="dropdown__role"><?= e($me['role_name']) ?></span>
                            <a href="<?= url('/dashboard') ?>">Kabinet</a>
                            <a href="<?= url('/profile') ?>">Profil</a>
                            <?php if ($me['role'] === 'admin'): ?>
                                <a href="<?= url('/admin/users') ?>">Foydalanuvchilar</a>
                                <a href="<?= url('/admin/messages') ?>">Xabarlar</a>
                            <?php endif; ?>
                            <form method="post" action="<?= url('/logout') ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="linklike">Chiqish</button>
                            </form>
                        </div>
                    </details>
                <?php else: ?>
                    <a class="btn btn--ghost btn--sm" href="<?= url('/login') ?>">Kirish</a>
                    <a class="btn btn--sm" href="<?= url('/register') ?>">Ro‘yxatdan o‘tish</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<main id="main" class="wrap main" tabindex="-1">
    <?php foreach (Session::messages() as $msg): ?>
        <div class="alert alert--<?= e($msg['type']) ?>" role="status">
            <span><?= e($msg['text']) ?></span>
            <button type="button" class="alert__close" aria-label="Yopish" hidden>×</button>
        </div>
    <?php endforeach; ?>

    <?= $content ?>
</main>

<footer class="footer">
    <div class="wrap footer__row">
        <div>
            <strong>Takror</strong> — xorijiy so‘zlarni oraliqli takrorlash tizimi.
            <div class="muted">© <?= date('Y') ?> · O‘quv loyihasi</div>
        </div>
        <nav class="footer__links" aria-label="Qo‘shimcha havolalar">
            <a href="<?= url('/about') ?>">Biz haqimizda</a>
            <a href="<?= url('/contact') ?>">Aloqa</a>
            <a href="<?= url('/decks') ?>">To‘plamlar</a>
        </nav>
    </div>
</footer>
</body>
</html>
