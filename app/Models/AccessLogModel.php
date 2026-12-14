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
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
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
}
