<?php

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\Url;

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/', array $query = []): string
{
    $link = Url::base() . '/' . ltrim($path, '/');
    if ($query) {
        $link .= '?' . http_build_query($query);
    }
    return $link === '' ? '/' : $link;
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . $path;
    $version = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . $path) . '?v=' . $version;
}

function redirect(string $path, array $query = []): never
{
    header('Location: ' . url($path, $query), true, 303);
    exit;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function user(): ?array
{
    return Auth::user();
}

function flash(string $type, string $text): void
{
    Session::flash($type, $text);
}

function qs(array $changes = []): string
{
    $params = array_merge($_GET, $changes);
    $params = array_filter($params, fn ($v) => $v !== null && $v !== '');
    return $params ? '?' . http_build_query($params) : '';
}

function sort_link(string $column, string $label, string $current, string $dir): string
{
    $nextDir = ($current === $column && $dir === 'asc') ? 'desc' : 'asc';
    $arrow = '';
    if ($current === $column) {
        $arrow = $dir === 'asc' ? ' ↑' : ' ↓';
    }
    return '<a href="' . e(qs(['sort' => $column, 'dir' => $nextDir, 'page' => null])) . '">' . e($label) . $arrow . '</a>';
}

function fmt_date(?string $value, bool $withTime = false): string
{
    if (!$value) {
        return '—';
    }
    $ts = strtotime($value);
    return $ts ? date($withTime ? 'd.m.Y H:i' : 'd.m.Y', $ts) : '—';
}

function fmt_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    return max(1, (int) round($bytes / 1024)) . ' KB';
}

function days_label(int $days): string
{
    if ($days === 0) {
        return 'bugun';
    }
    if ($days < 0) {
        return abs($days) . ' kun kechikkan';
    }
    return $days === 1 ? 'ertaga' : $days . ' kundan keyin';
}
