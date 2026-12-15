<?php

declare(strict_types=1);

namespace App\Services;

class SessionManagerService
{
    private string $sessionDir;

    public function __construct()
    {
        $this->sessionDir = dirname(__DIR__, 2) . '/storage/sessions';
    }

    /**
     * Mem-parse format serialisasi sesi PHP standar (php_serialize/php) tanpa menyentuh $_SESSION aktif.
     *
     * @return array<string, mixed>
     */
    private function parsePhpSessionData(string $raw): array
    {
        $result = [];
        $offset = 0;
        $len = strlen($raw);
        while ($offset < $len) {
            $pipePos = strpos($raw, '|', $offset);
            if ($pipePos === false) {
                break;
            }
            $key = substr($raw, $offset, $pipePos - $offset);
            $offset = $pipePos + 1;

            $remaining = substr($raw, $offset);
            if ($remaining === '') {
                break;
            }
            $val = @unserialize($remaining, ['allowed_classes' => false]);
            if ($val === false && !str_starts_with($remaining, 'b:0;')) {
                break;
            }
            $result[$key] = $val;
            $serialized = serialize($val);
            $offset += strlen($serialized);
        }
        return $result;
    }

    private function hashFilename(string $filename): string
    {
        return hash('sha256', 'sess-handle:' . $filename);
    }

    /**
     * Mengembalikan daftar sesi login aktif di storage/sessions tanpa mengekspos raw session ID.
     *
     * @return array<int, array{
     *   hash: string,
     *   user_id: int,
     *   username: string,
     *   full_name: string,
     *   role: string,
     *   last_activity: int,
     *   is_current: bool
     * }>
     */
    public function listActiveSessions(string $currentSessionId): array
    {
        if (!is_dir($this->sessionDir)) {
            return [];
        }

        $files = @scandir($this->sessionDir);
        if (!is_array($files)) {
            return [];
        }

        $currentFile = 'sess_' . $currentSessionId;
        $sessions = [];

        foreach ($files as $file) {
            if (!preg_match('/^sess_[a-zA-Z0-9,-]+$/', $file)) {
                continue;
            }
            $fullPath = $this->sessionDir . '/' . $file;
            if (!is_file($fullPath) || !is_readable($fullPath)) {
                continue;
            }
            $raw = @file_get_contents($fullPath);
            if (!is_string($raw) || $raw === '') {
                continue;
            }
            $parsed = $this->parsePhpSessionData($raw);
            $userId = (int) ($parsed['user_id'] ?? 0);
            if ($userId <= 0) {
                continue;
            }

            $sessions[] = [
                'hash' => $this->hashFilename($file),
                'user_id' => $userId,
                'username' => (string) ($parsed['username'] ?? '-'),
                'full_name' => (string) ($parsed['full_name'] ?? 'Pengguna'),
                'role' => (string) ($parsed['role'] ?? '-'),
                'last_activity' => (int) ($parsed['LAST_ACTIVITY'] ?? @filemtime($fullPath) ?: time()),
                'is_current' => ($file === $currentFile),
            ];
        }

        usort($sessions, static fn (array $a, array $b): int => $b['last_activity'] <=> $a['last_activity']);
        return $sessions;
    }

    /**
     * Menghapus file sesi berdasarkan cakupan (all / role / single), tidak pernah menghapus sesi saat ini.
     */
    public function forceLogout(
        string $currentSessionId,
        string $scope,
        string $targetRole = '',
        string $targetHash = ''
    ): int {
        if (!is_dir($this->sessionDir)) {
            return 0;
        }
        $files = @scandir($this->sessionDir);
        if (!is_array($files)) {
            return 0;
        }

        $currentFile = 'sess_' . $currentSessionId;
        $removed = 0;

        foreach ($files as $file) {
            if ($file === $currentFile || !preg_match('/^sess_[a-zA-Z0-9,-]+$/', $file)) {
                continue;
            }
            $fullPath = $this->sessionDir . '/' . $file;
            if (!is_file($fullPath)) {
                continue;
            }

            if ($scope === 'all') {
                if (@unlink($fullPath)) {
                    $removed++;
                }
                continue;
            }

            if ($scope === 'single') {
                if ($targetHash !== '' && hash_equals($this->hashFilename($file), $targetHash)) {
                    if (@unlink($fullPath)) {
                        $removed++;
                    }
                    break;
                }
                continue;
            }

            if ($scope === 'role' && in_array($targetRole, ['Admin', 'Guru', 'Siswa'], true)) {
                $raw = @file_get_contents($fullPath);
                if (!is_string($raw) || $raw === '') {
                    continue;
                }
                $parsed = $this->parsePhpSessionData($raw);
                if ((string) ($parsed['role'] ?? '') === $targetRole) {
                    if (@unlink($fullPath)) {
                        $removed++;
                    }
                }
            }
        }

        return $removed;
    }
}
