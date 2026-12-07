<?php

namespace App\Core;

final class View
{
    private const ERRORS = [
        403 => ['Ruxsat yo‘q', 'Bu amalni bajarish uchun huquqingiz yetarli emas.'],
        404 => ['Sahifa topilmadi', 'Siz qidirgan sahifa yoki yozuv mavjud emas.'],
        405 => ['Noto‘g‘ri so‘rov', 'Bu manzil ushbu usuldagi so‘rovni qabul qilmaydi.'],
        419 => ['Sahifa eskirgan', 'Xavfsizlik kaliti mos kelmadi. Sahifani yangilab, qaytadan urinib ko‘ring.'],
        429 => ['Juda ko‘p urinish', 'Birozdan so‘ng qayta urinib ko‘ring.'],
        500 => ['Server xatosi', 'Kutilmagan xato yuz berdi. Keyinroq qayta urinib ko‘ring.'],
    ];

    public static function render(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: same-origin');

        $data += ['title' => null, 'description' => null, 'noindex' => false];
        $data['content'] = self::capture($view, $data);
        echo self::capture('layouts/main', $data);
    }

    public static function capture(string $__view, array $__data = []): string
    {
        $__path = BASE_PATH . '/app/Views/' . $__view . '.php';
        if (!is_file($__path)) {
            throw new \RuntimeException('View topilmadi: ' . $__view);
        }

        extract($__data, EXTR_SKIP);
        ob_start();
        include $__path;
        return (string) ob_get_clean();
    }

    public static function partial(string $view, array $data = []): void
    {
        echo self::capture('partials/' . $view, $data);
    }

    public static function error(int $status, string $message = ''): void
    {
        [$heading, $text] = self::ERRORS[$status] ?? self::ERRORS[500];
        self::render('errors/show', [
            'title' => $heading,
            'heading' => $heading,
            'text' => $message ?: $text,
            'status' => $status,
            'noindex' => true,
        ], $status);
    }
}
