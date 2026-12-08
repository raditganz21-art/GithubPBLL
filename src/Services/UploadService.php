<?php

declare(strict_types=1);

namespace App\Services;

final class UploadService
{
    private string $baseStoragePath;

    public function __construct(?string $baseStoragePath = null)
    {
        $this->baseStoragePath = $baseStoragePath ?? dirname(__DIR__, 2) . '/storage';
    }

    /**
     * Menyimpan poster kegiatan (JPG, JPEG, PNG, WebP) maksimal 5 MB.
     *
     * @param array<string, mixed> $file
     */
    public function storePoster(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Poster kegiatan wajib diunggah.');
        }

        $maxBytes = 5 * 1024 * 1024;
        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
            throw new \RuntimeException('Ukuran poster maksimal 5 MB.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new \RuntimeException('Berkas poster tidak valid.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowedMimes[$mime])) {
            throw new \RuntimeException('Format poster harus JPEG, JPG, PNG, atau WebP.');
        }

        $dir = $this->baseStoragePath . '/uploads/posters';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime];
        $destination = $dir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new \RuntimeException('Gagal menyimpan poster kegiatan.');
        }

        return 'posters/' . $filename;
    }

    /**
     * Menyimpan panduan kegiatan opsional (PDF) maksimal 10 MB.
     *
     * @param array<string, mixed> $file
     */
    public function storeGuidebook(array $file): ?string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Gagal mengunggah berkas panduan kegiatan.');
        }

        $maxBytes = 10 * 1024 * 1024;
        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
            throw new \RuntimeException('Ukuran panduan kegiatan maksimal 10 MB.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new \RuntimeException('Berkas panduan tidak valid.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $header = file_get_contents($tmpPath, false, null, 0, 5);

        if ($mime !== 'application/pdf' || $header !== '%PDF-') {
            throw new \RuntimeException('Panduan kegiatan harus berupa dokumen PDF yang sah.');
        }

        $dir = $this->baseStoragePath . '/uploads/guidebooks';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = bin2hex(random_bytes(16)) . '.pdf';
        $destination = $dir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new \RuntimeException('Gagal menyimpan panduan kegiatan.');
        }

        return 'guidebooks/' . $filename;
    }

    /**
     * Menyimpan surat keabsahan penyelenggara (PDF) ke direktori privat di luar public/.
     *
     * @param array<string, mixed> $file
     * @return array{stored_filename: string, original_name: string}
     */
    public function storeVerificationDocument(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Surat keabsahan penyelenggara (PDF) wajib diunggah.');
        }

        $maxBytes = 5 * 1024 * 1024;
        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
            throw new \RuntimeException('Ukuran surat keabsahan maksimal 5 MB.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new \RuntimeException('Berkas unggahan tidak valid.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $header = file_get_contents($tmpPath, false, null, 0, 5);

        if ($mime !== 'application/pdf' || $header !== '%PDF-') {
            throw new \RuntimeException('Format surat keabsahan harus berupa file PDF yang sah.');
        }

        $privateDir = $this->baseStoragePath . '/private/verification_docs';
        if (!is_dir($privateDir)) {
            mkdir($privateDir, 0750, true);
        }

        $safeFilename = bin2hex(random_bytes(16)) . '.pdf';
        $destination = $privateDir . '/' . $safeFilename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new \RuntimeException('Gagal menyimpan surat keabsahan penyelenggara.');
        }

        @chmod($destination, 0640);

        return [
            'stored_filename' => $safeFilename,
            'original_name' => basename((string) ($file['name'] ?? 'surat-keabsahan.pdf')),
        ];
    }
}