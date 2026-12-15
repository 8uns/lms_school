<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class AccessLogModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Mencatat aktivitas sensitif ke tabel access_logs.
     * Kegagalan pencatatan tidak boleh menghentikan alur utama aplikasi.
     */
    public function record(?int $userId, string $action): void
    {
        try {
            $remoteAddr = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $ip = $remoteAddr;
            $trustedProxies = ['127.0.0.1', '::1'];
            $envProxies = trim((string) ($_ENV['TRUSTED_PROXIES'] ?? ''));
            if ($envProxies !== '') {
                foreach (explode(',', $envProxies) as $p) {
                    $p = trim($p);
                    if ($p !== '') {
                        $trustedProxies[] = $p;
                    }
                }
            }
            if (in_array($remoteAddr, $trustedProxies, true) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                $forwarded = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
                $candidate = trim($forwarded[0]);
                if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                    $ip = $candidate;
                }
            }
            $ip = substr($ip, 0, 45);
            $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
            $safeAction = substr(trim($action), 0, 255);

            $stmt = $this->db->prepare(
                'INSERT INTO access_logs (user_id, action, ip_address, user_agent) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$userId, $safeAction, $ip, $userAgent]);
        } catch (\Throwable $e) {
            error_log('AccessLogModel::record gagal: ' . $e->getMessage());
        }
    }

    public function getLatest(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        $stmt = $this->db->prepare(
            'SELECT al.id, al.user_id, al.action, al.ip_address, al.user_agent, al.created_at,
                    u.username, u.full_name, u.role
             FROM access_logs al
             LEFT JOIN users u ON u.id = al.user_id
             ORDER BY al.created_at DESC, al.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countToday(): int
    {
        $stmt = $this->db->query(
            'SELECT COUNT(*) AS total FROM access_logs WHERE DATE(created_at) = CURDATE()'
        );
        $row = $stmt->fetch();
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Menghitung jumlah pelanggaran fokus/layar ujian siswa untuk 1 submission di server.
     */
    public function countExamViolations(int $studentId, int $submissionId): int
    {
        if ($studentId <= 0 || $submissionId <= 0) {
            return 0;
        }
        $prefix = 'EXAM_VIOLATION:sub=' . $submissionId . ':%';
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM access_logs WHERE user_id = ? AND action LIKE ?'
        );
        $stmt->execute([$studentId, $prefix]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil peta [submission_id => violation_count] dalam satu query untuk halaman Monitoring Guru.
     *
     * @param int[] $studentIds
     * @return array<int, int>
     */
    public function getExamViolationMapForStudents(array $studentIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $studentIds), static fn (int $v): bool => $v > 0)));
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT action FROM access_logs
             WHERE user_id IN ({$placeholders})
               AND action LIKE 'EXAM_VIOLATION:sub=%'"
        );
        $stmt->execute($ids);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $action = (string) ($row['action'] ?? '');
            if (preg_match('/^EXAM_VIOLATION:sub=(\d+):/', $action, $m)) {
                $subId = (int) $m[1];
                $map[$subId] = ($map[$subId] ?? 0) + 1;
            }
        }
        return $map;
    }
}
