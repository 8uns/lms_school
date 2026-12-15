<?php

declare(strict_types=1);

namespace App\Services;

class FileUploadService
{
    private const MAX_FILE_BYTES = 10 * 1024 * 1024; // 10 MB

    /** @var array<string, string[]> */
    private const ALLOWED_EXTENSIONS_TO_MIMES = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'xls'  => ['application/vnd.ms-excel', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
    ];

    private string $baseStorageDir;

    public function __construct()
    {
        $this->baseStorageDir = dirname(__DIR__, 2) . '/storage/uploads';
    }

    /**
     * Memvalidasi & menyimpan file unggahan ke storage/uploads/<subdir>/ dengan nama acak.
     *
     * @param array<string, mixed> $file Entri dari $_FILES['field']
     * @param string[]|null $allowedExtensions Allow-list ekstensi khusus (opsional)
     * @return array{ok: bool, path?: string, message: string}
     */
    public function store(array $file, string $subdir, ?array $allowedExtensions = null): array
    {
        if (!preg_match('/^[a-z0-9_-]+$/i', $subdir)) {
            return ['ok' => false, 'message' => 'Direktori penyimpanan tidak valid.'];
        }

        $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'message' => 'Gagal mengunggah file (kode: ' . $errCode . ').'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'message' => 'File unggahan tidak valid.'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_FILE_BYTES) {
            return ['ok' => false, 'message' => 'Ukuran file harus lebih dari 0 dan maksimal 10 MB.'];
        }

        $origName = (string) ($file['name'] ?? '');
        $ext = strtolower((string) pathinfo($origName, PATHINFO_EXTENSION));
        $allowedMap = self::ALLOWED_EXTENSIONS_TO_MIMES;
        if ($allowedExtensions !== null) {
            $allowedMap = array_intersect_key($allowedMap, array_flip($allowedExtensions));
        }

        if ($ext === '' || !isset($allowedMap[$ext])) {
            return ['ok' => false, 'message' => 'Format file tidak didukung. Gunakan PDF, dokumen Office, atau gambar.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($tmpPath);
        if (!in_array($detectedMime, $allowedMap[$ext], true)) {
            return ['ok' => false, 'message' => 'Tipe file asli tidak sesuai dengan ekstensi (ditolak demi keamanan).'];
        }

        $targetDir = $this->baseStorageDir . '/' . $subdir;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0750, true) && !is_dir($targetDir)) {
            return ['ok' => false, 'message' => 'Gagal menyiapkan folder penyimpanan server.'];
        }

        $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetPath = $targetDir . '/' . $randomName;
        if (!move_uploaded_file($tmpPath, $targetPath)) {
            return ['ok' => false, 'message' => 'Gagal memindahkan file ke penyimpanan aman.'];
        }
        @chmod($targetPath, 0640);

        return [
            'ok' => true,
            'path' => $subdir . '/' . $randomName,
            'message' => 'File berhasil diunggah.',
        ];
    }

    public function resolveSafePath(?string $relativePath): ?string
    {
        if (!is_string($relativePath) || trim($relativePath) === '') {
            return null;
        }
        $clean = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if (str_contains($clean, '..')) {
            return null;
        }

        $baseReal = realpath($this->baseStorageDir);
        if ($baseReal === false) {
            return null;
        }

        $fullReal = realpath($this->baseStorageDir . '/' . $clean);
        if ($fullReal === false || !is_file($fullReal)) {
            return null;
        }

        if (!str_starts_with($fullReal, $baseReal . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $fullReal;
    }

    public function deleteFile(?string $relativePath): void
    {
        $real = $this->resolveSafePath($relativePath);
        if ($real !== null) {
            @unlink($real);
        }
    }

    public function streamDownload(?string $relativePath, string $downloadBaseName): bool
    {
        $real = $this->resolveSafePath($relativePath);
        if ($real === null) {
            return false;
        }

        $ext = strtolower((string) pathinfo($real, PATHINFO_EXTENSION));
        $safeBase = preg_replace('/[^a-zA-Z0-9._-]+/', '-', trim($downloadBaseName));
        $safeBase = trim((string) $safeBase, '-.');
        if ($safeBase === '') {
            $safeBase = 'lampiran';
        }
        $filename = $ext !== '' ? $safeBase . '.' . $ext : $safeBase;

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) ($finfo->file($real) ?: 'application/octet-stream');

        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . (string) filesize($real));
        readfile($real);
        return true;
    }
}
