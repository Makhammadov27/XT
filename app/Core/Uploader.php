<?php

namespace App\Core;

use finfo;

final class Uploader
{
    public const TYPES = [
        'image' => [
            'label' => 'Rasm',
            'ext' => ['jpg', 'jpeg', 'png', 'webp'],
            'mime' => ['image/jpeg', 'image/png', 'image/webp'],
            'max' => 2 * 1024 * 1024,
        ],
        'pdf' => [
            'label' => 'PDF hujjat',
            'ext' => ['pdf'],
            'mime' => ['application/pdf'],
            'max' => 5 * 1024 * 1024,
        ],
        'video' => [
            'label' => 'Video',
            'ext' => ['mp4'],
            'mime' => ['video/mp4'],
            'max' => 20 * 1024 * 1024,
        ],
    ];

    public static function dir(string $kind): string
    {
        return BASE_PATH . '/storage/uploads/' . $kind;
    }

    public static function store(array $file, ?string $onlyKind = null): array
    {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            throw new UploadException('Fayl hajmi ruxsat etilganidan katta.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new UploadException('Fayl yuklanmadi. Qaytadan urinib ko‘ring.');
        }

        $original = basename(str_replace('\\', '/', (string) $file['name']));
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $kind = self::kindByExtension($ext);

        if ($kind === null) {
            throw new UploadException('Faqat JPG, PNG, WEBP, PDF yoki MP4 fayl yuklash mumkin.');
        }
        if ($onlyKind !== null && $kind !== $onlyKind) {
            throw new UploadException('Almashtirilayotgan fayl turi bir xil bo‘lishi kerak: ' . self::TYPES[$onlyKind]['label'] . '.');
        }

        $rules = self::TYPES[$kind];
        $size = (int) $file['size'];
        if ($size <= 0 || $size > $rules['max']) {
            throw new UploadException(sprintf('%s hajmi %s dan oshmasligi kerak.', $rules['label'], fmt_size($rules['max'])));
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        if (!in_array($mime, $rules['mime'], true)) {
            throw new UploadException('Fayl mazmuni kengaytmasiga mos emas.');
        }
        if ($kind === 'image' && @getimagesize($file['tmp_name']) === false) {
            throw new UploadException('Rasm fayli buzilgan.');
        }

        $stored = bin2hex(random_bytes(16)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        $dir = self::dir($kind);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new UploadException('Saqlash papkasi mavjud emas.');
        }
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)) {
            throw new UploadException('Faylni saqlab bo‘lmadi.');
        }

        return [
            'kind' => $kind,
            'stored_name' => $stored,
            'original_name' => mb_substr($original, 0, 255),
            'mime' => $mime,
            'size' => $size,
        ];
    }

    public static function remove(string $kind, string $stored): void
    {
        if (!preg_match('/^[a-f0-9]{32}\.[a-z0-9]{3,4}$/', $stored)) {
            return;
        }
        $path = self::dir($kind) . '/' . $stored;
        if (is_file($path)) {
            unlink($path);
        }
    }

    private static function kindByExtension(string $ext): ?string
    {
        foreach (self::TYPES as $kind => $rules) {
            if (in_array($ext, $rules['ext'], true)) {
                return $kind;
            }
        }
        return null;
    }
}
