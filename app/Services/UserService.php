<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\UserModel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class UserService
{
    private const MAX_FILE_SIZE = 5242880; // 5 MB
    private const MAX_ROWS = 1000;
    private const ALLOWED_EXTENSIONS = ['xlsx', 'xls'];
    private const ALLOWED_READERS = ['Xlsx', 'Xls'];
    private const ALLOWED_MIMES = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-excel',
        'application/zip',
        'application/octet-stream',
    ];

    private UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    /**
     * Impor akun siswa dari file Excel (.xlsx/.xls) dengan validasi keamanan MIME, ukuran, dan batas baris.
     *
     * @return array{success: bool, imported: int, skipped: int, message: string}
     */
    public function importStudents(array $files): array
    {
        if (!isset($files['importfile']) || !is_array($files['importfile'])) {
            return ['success' => false, 'imported' => 0, 'skipped' => 0, 'message' => 'File impor tidak ditemukan.'];
        }

        $upload = $files['importfile'];
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'imported' => 0, 'skipped' => 0, 'message' => 'Gagal mengunggah file.'];
        }

        $filePath = (string) ($upload['tmp_name'] ?? '');
        $fileName = (string) ($upload['name'] ?? '');
        $fileSize = (int) ($upload['size'] ?? 0);

        if ($filePath === '' || !is_uploaded_file($filePath)) {
            return ['success' => false, 'imported' => 0, 'skipped' => 0, 'message' => 'File unggahan tidak valid.'];
        }

        if ($fileSize <= 0 || $fileSize > self::MAX_FILE_SIZE) {
            return ['success' => false, 'imported' => 0, 'skipped' => 0, 'message' => 'Ukuran file melebihi batas maksimal 5 MB.'];
        }

        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            return ['success' => false, 'imported' => 0, 'skipped' => 0, 'message' => 'Format file harus .xlsx atau .xls.'];
        }

        // Validasi MIME asli berdasarkan konten file
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($filePath);
        if (!in_array($detectedMime, self::ALLOWED_MIMES, true)) {
            return ['success' => false, 'imported' => 0, 'skipped' => 0, 'message' => 'Tipe file tidak valid. Unggah berkas Excel asli (.xlsx/.xls).'];
        }

        try {
            // Identifikasi reader secara ketat (tolak HTML/XML/CSV yang menyamar sebagai .xls/.xlsx)
            $readerType = IOFactory::identify($filePath, self::ALLOWED_READERS);
            if (!in_array($readerType, self::ALLOWED_READERS, true)) {
                return ['success' => false, 'imported' => 0, 'skipped' => 0, 'message' => 'Format isi file Excel tidak didukung.'];
            }

            $reader = IOFactory::createReader($readerType);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $data = $sheet->toArray(null, false, false, false);

            if (count($data) <= 1) {
                return ['success' => false, 'imported' => 0, 'skipped' => 0, 'message' => 'File Excel tidak memiliki baris data siswa.'];
            }

            if (count($data) - 1 > self::MAX_ROWS) {
                return ['success' => false, 'imported' => 0, 'skipped' => 0, 'message' => 'Maksimal ' . self::MAX_ROWS . ' baris siswa per impor.'];
            }

            $imported = 0;
            $skipped = 0;

            // Kolom: A (0) = Nama Lengkap, B (1) = NISN
            foreach ($data as $index => $row) {
                if ($index === 0) {
                    continue;
                }

                $fullName = trim((string) ($row[0] ?? ''));
                $nisn = trim((string) ($row[1] ?? ''));

                // Tolak baris kosong, terlalu panjang, atau karakter formula injection di awal
                if (
                    $fullName === '' || $nisn === ''
                    || mb_strlen($nisn) > 50 || mb_strlen($fullName) > 100
                    || preg_match('/^[=+\-@]/', $fullName)
                    || preg_match('/^[=+\-@]/', $nisn)
                ) {
                    $skipped++;
                    continue;
                }

                $saved = $this->userModel->createSiswaFromImport([
                    'username' => $nisn,
                    'password' => $nisn,
                    'full_name' => $fullName,
                ]);

                if ($saved) {
                    $imported++;
                } else {
                    $skipped++;
                }
            }

            if ($imported === 0) {
                return [
                    'success' => false,
                    'imported' => 0,
                    'skipped' => $skipped,
                    'message' => "Tidak ada siswa yang berhasil diimpor ({$skipped} baris dilewati/duplikat).",
                ];
            }

            return [
                'success' => true,
                'imported' => $imported,
                'skipped' => $skipped,
                'message' => "Berhasil mengimpor {$imported} siswa" . ($skipped > 0 ? " ({$skipped} baris dilewati/duplikat)." : '.'),
            ];
        } catch (\Throwable $e) {
            error_log('UserService::importStudents gagal: ' . $e->getMessage());
            return ['success' => false, 'imported' => 0, 'skipped' => 0, 'message' => 'Gagal membaca file Excel. Pastikan file tidak rusak.'];
        }
    }
}
