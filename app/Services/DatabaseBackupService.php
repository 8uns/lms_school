<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class DatabaseBackupService
{
    private string $backupDir;

    public function __construct()
    {
        $this->backupDir = dirname(__DIR__, 2) . '/storage/backups';
    }

    private function ensureDir(): bool
    {
        if (is_dir($this->backupDir)) {
            return true;
        }
        return @mkdir($this->backupDir, 0750, true) || is_dir($this->backupDir);
    }

    /**
     * Membuat snapshot backup SQL penuh menggunakan PDO murni (tanpa exec/shell).
     *
     * @return array{ok: bool, filename?: string, size?: int, message: string}
     */
    public function createBackup(): array
    {
        if (!$this->ensureDir()) {
            return ['ok' => false, 'message' => 'Gagal menyiapkan direktori storage/backups.'];
        }

        $filename = 'backup_lms_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.sql';
        $targetPath = $this->backupDir . '/' . $filename;

        $fh = @fopen($targetPath, 'wb');
        if ($fh === false) {
            return ['ok' => false, 'message' => 'Gagal membuat file backup di server.'];
        }

        try {
            $db = Database::getConnection();
            fwrite($fh, '-- ' . app_name() . ' (' . school_name() . ") — Backup Database\n");
            fwrite($fh, '-- Dibuat pada: ' . date('Y-m-d H:i:s') . " WIT (Asia/Jayapura)\n\n");
            fwrite($fh, "SET NAMES utf8mb4;\nSET TIME_ZONE = '+09:00';\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

            $tablesStmt = $db->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = [];
            foreach ($tablesStmt->fetchAll(\PDO::FETCH_NUM) as $row) {
                $tName = (string) ($row[0] ?? '');
                if ($tName !== '' && preg_match('/^[a-zA-Z0-9_]+$/', $tName)) {
                    $tables[] = $tName;
                }
            }

            foreach ($tables as $table) {
                $createRow = $db->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_NUM);
                $createSql = (string) ($createRow[1] ?? '');
                if ($createSql === '') {
                    continue;
                }

                fwrite($fh, "-- --------------------------------------------------------\n");
                fwrite($fh, "-- Struktur tabel `{$table}`\n");
                fwrite($fh, "-- --------------------------------------------------------\n");
                fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n");
                fwrite($fh, $createSql . ";\n\n");

                $dataStmt = $db->query("SELECT * FROM `{$table}`");
                $batch = [];
                $colList = '';

                while ($row = $dataStmt->fetch(\PDO::FETCH_ASSOC)) {
                    if ($colList === '') {
                        $cols = array_map(static fn (string $c): string => '`' . str_replace('`', '``', $c) . '`', array_keys($row));
                        $colList = implode(', ', $cols);
                    }

                    $vals = [];
                    foreach ($row as $v) {
                        if ($v === null) {
                            $vals[] = 'NULL';
                        } elseif (is_int($v) || is_float($v)) {
                            $vals[] = (string) $v;
                        } else {
                            $vals[] = $db->quote((string) $v);
                        }
                    }
                    $batch[] = '(' . implode(', ', $vals) . ')';

                    if (count($batch) >= 100) {
                        fwrite($fh, "INSERT INTO `{$table}` ({$colList}) VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }

                if (!empty($batch)) {
                    fwrite($fh, "INSERT INTO `{$table}` ({$colList}) VALUES\n" . implode(",\n", $batch) . ";\n");
                }
                fwrite($fh, "\n");
            }

            fwrite($fh, "SET FOREIGN_KEY_CHECKS = 1;\n");
            fclose($fh);
            @chmod($targetPath, 0640);

            return [
                'ok' => true,
                'filename' => $filename,
                'size' => (int) (@filesize($targetPath) ?: 0),
                'message' => "Backup database berhasil dibuat ({$filename}).",
            ];
        } catch (\Throwable $e) {
            if (is_resource($fh)) {
                fclose($fh);
            }
            @unlink($targetPath);
            error_log('DatabaseBackupService::createBackup gagal: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Gagal membuat backup database. Periksa log server.'];
        }
    }

    public function resolveSafeBackupPath(string $filename): ?string
    {
        $clean = basename(trim($filename));
        if (!preg_match('/^backup_[a-zA-Z0-9_-]+\.sql$/', $clean)) {
            return null;
        }
        $baseReal = realpath($this->backupDir);
        if ($baseReal === false) {
            return null;
        }
        $fullReal = realpath($this->backupDir . '/' . $clean);
        if ($fullReal === false || !is_file($fullReal)) {
            return null;
        }
        if (!str_starts_with($fullReal, $baseReal . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $fullReal;
    }

    /**
     * @return array<int, array{filename: string, size: int, created_at: int}>
     */
    public function listBackups(): array
    {
        if (!is_dir($this->backupDir)) {
            return [];
        }
        $files = @scandir($this->backupDir);
        if (!is_array($files)) {
            return [];
        }

        $items = [];
        foreach ($files as $file) {
            if (!preg_match('/^backup_[a-zA-Z0-9_-]+\.sql$/', $file)) {
                continue;
            }
            $full = $this->backupDir . '/' . $file;
            if (!is_file($full)) {
                continue;
            }
            $items[] = [
                'filename' => $file,
                'size' => (int) (@filesize($full) ?: 0),
                'created_at' => (int) (@filemtime($full) ?: 0),
            ];
        }

        usort($items, static fn (array $a, array $b): int => $b['created_at'] <=> $a['created_at']);
        return $items;
    }

    public function deleteBackup(string $filename): bool
    {
        $real = $this->resolveSafeBackupPath($filename);
        if ($real === null) {
            return false;
        }
        return @unlink($real);
    }

    public function streamDownload(string $filename): bool
    {
        $real = $this->resolveSafeBackupPath($filename);
        if ($real === null) {
            return false;
        }
        $safeName = basename($real);
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: application/sql; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Content-Length: ' . (string) filesize($real));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        readfile($real);
        return true;
    }
}
