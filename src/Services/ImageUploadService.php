<?php
declare(strict_types=1);

namespace App\Services;

use finfo;
use RuntimeException;

/**
 * Bezpieczna obsługa uploadu zdjęć produktów:
 * - weryfikacja realnego typu MIME przez finfo_file (nie po rozszerzeniu nazwy!)
 * - limit rozmiaru 2 MB
 * - losowa nazwa pliku (bin2hex(random_bytes(16)))
 */
final class ImageUploadService
{
    private const MAX_BYTES = 2 * 1024 * 1024; // 2 MB
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * @param array<string, mixed> $file Element tablicy $_FILES
     * @param bool $isUploadedCheck W testach jednostkowych CLI można przekazać false
     */
    public static function upload(array $file, string $targetDir, bool $isUploadedCheck = true): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Błąd przesyłania pliku graficznego.');
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new RuntimeException('Plik tymczasowy nie istnieje.');
        }
        if ($isUploadedCheck && !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Nieprawidłowe źródło pliku.');
        }

        $size = (int)($file['size'] ?? filesize($tmpPath));
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new RuntimeException('Plik graficzny może mieć maksymalnie 2 MB.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);
        if (!is_string($mime) || !isset(self::ALLOWED_MIME[$mime])) {
            throw new RuntimeException('Dozwolone są wyłącznie obrazy JPG, PNG lub WEBP.');
        }

        $ext = self::ALLOWED_MIME[$mime];
        $fileName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destDir = rtrim($targetDir, '/\\');
        if (!is_dir($destDir)) {
            mkdir($destDir, 0775, true);
        }

        $destPath = $destDir . DIRECTORY_SEPARATOR . $fileName;
        $moved = $isUploadedCheck ? move_uploaded_file($tmpPath, $destPath) : copy($tmpPath, $destPath);
        if (!$moved) {
            throw new RuntimeException('Nie udało się zapisać pliku na serwerze.');
        }

        return '/uploads/products/' . $fileName;
    }
}
