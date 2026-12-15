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

    public function getLatest(int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));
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

    /**
     * Membangun klausa WHERE terparameterisasi untuk filter pencarian & level log.
     *
     * @return array{0: string, 1: array<int, string>}
     */
    private function buildLogFilter(string $search, string $level): array
    {
        $clauses = [];
        $params = [];

        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $clauses[] = '(al.action LIKE ? OR al.ip_address LIKE ? OR COALESCE(u.full_name, \'\') LIKE ? OR COALESCE(u.username, \'\') LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $level = strtolower(trim($level));
        $warningExpr = "(LOWER(al.action) LIKE '%gagal%' OR LOWER(al.action) LIKE '%hapus%' OR al.action LIKE 'EXAM_VIOLATION:%')";
        $dangerExpr = "(al.action LIKE 'EXAM_FORCE_SUBMIT:%' OR LOWER(al.action) LIKE '%error%')";

        if ($level === 'danger') {
            $clauses[] = $dangerExpr;
        } elseif ($level === 'warning') {
            $clauses[] = "({$warningExpr} AND NOT {$dangerExpr})";
        } elseif ($level === 'info') {
            $clauses[] = "(NOT {$warningExpr} AND NOT {$dangerExpr})";
        }

        $where = empty($clauses) ? '' : ' WHERE ' . implode(' AND ', $clauses);
        return [$where, $params];
    }

    public function countFiltered(string $search = '', string $level = ''): int
    {
        [$where, $params] = $this->buildLogFilter($search, $level);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM access_logs al LEFT JOIN users u ON u.id = al.user_id{$where}"
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getPaginated(int $limit = 15, int $offset = 0, string $search = '', string $level = ''): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        [$where, $params] = $this->buildLogFilter($search, $level);

        $sql = "SELECT al.id, al.user_id, al.action, al.ip_address, al.user_agent, al.created_at,
                       u.username, u.full_name, u.role
                FROM access_logs al
                LEFT JOIN users u ON u.id = al.user_id{$where}
                ORDER BY al.created_at DESC, al.id DESC
                LIMIT ? OFFSET ?";
        $stmt = $this->db->prepare($sql);
        $idx = 1;
        foreach ($params as $p) {
            $stmt->bindValue($idx++, $p, \PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $limit, \PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ringkasan total log per level (1 query agregasi tanpa menarik isi tabel).
     *
     * @return array{info: int, warning: int, danger: int}
     */
    public function getLevelStats(): array
    {
        $stmt = $this->db->query(
            "SELECT
                SUM(CASE WHEN action LIKE 'EXAM_FORCE_SUBMIT:%' OR LOWER(action) LIKE '%error%' THEN 1 ELSE 0 END) AS danger_cnt,
                SUM(CASE WHEN (LOWER(action) LIKE '%gagal%' OR LOWER(action) LIKE '%hapus%' OR action LIKE 'EXAM_VIOLATION:%')
                          AND NOT (action LIKE 'EXAM_FORCE_SUBMIT:%' OR LOWER(action) LIKE '%error%') THEN 1 ELSE 0 END) AS warning_cnt,
                COUNT(*) AS total_cnt
             FROM access_logs"
        );
        $row = $stmt->fetch() ?: [];
        $danger = (int) ($row['danger_cnt'] ?? 0);
        $warning = (int) ($row['warning_cnt'] ?? 0);
        $total = (int) ($row['total_cnt'] ?? 0);
        return [
            'info' => max(0, $total - $warning - $danger),
            'warning' => $warning,
            'danger' => $danger,
        ];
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
