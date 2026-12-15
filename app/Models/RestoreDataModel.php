<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class RestoreDataModel
{
    public const ALLOWED_ENTITIES = ['users', 'classrooms', 'subjects', 'academic_years'];

    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Ringkasan jumlah data terhapus lunak pada 4 entitas utama.
     *
     * @return array<string, int>
     */
    public function getDeletedCounts(): array
    {
        return [
            'users' => (int) $this->db->query('SELECT COUNT(*) FROM users WHERE is_deleted = 1')->fetchColumn(),
            'classrooms' => (int) $this->db->query('SELECT COUNT(*) FROM classrooms WHERE is_deleted = 1')->fetchColumn(),
            'subjects' => (int) $this->db->query('SELECT COUNT(*) FROM subjects WHERE is_deleted = 1')->fetchColumn(),
            'academic_years' => (int) $this->db->query('SELECT COUNT(*) FROM academic_years WHERE is_deleted = 1')->fetchColumn(),
        ];
    }

    public function countDeleted(string $entity, string $search = ''): int
    {
        if (!in_array($entity, self::ALLOWED_ENTITIES, true)) {
            return 0;
        }
        $search = trim($search);
        $like = '%' . $search . '%';

        switch ($entity) {
            case 'users':
                $sql = 'SELECT COUNT(*) FROM users WHERE is_deleted = 1';
                $params = [];
                if ($search !== '') {
                    $sql .= ' AND (full_name LIKE ? OR username LIKE ? OR role LIKE ?)';
                    $params = [$like, $like, $like];
                }
                break;
            case 'classrooms':
                $sql = 'SELECT COUNT(*) FROM classrooms WHERE is_deleted = 1';
                $params = [];
                if ($search !== '') {
                    $sql .= ' AND class_name LIKE ?';
                    $params = [$like];
                }
                break;
            case 'subjects':
                $sql = 'SELECT COUNT(*) FROM subjects WHERE is_deleted = 1';
                $params = [];
                if ($search !== '') {
                    $sql .= ' AND subject_name LIKE ?';
                    $params = [$like];
                }
                break;
            case 'academic_years':
                $sql = 'SELECT COUNT(*) FROM academic_years WHERE is_deleted = 1';
                $params = [];
                if ($search !== '') {
                    $sql .= ' AND (year_name LIKE ? OR semester LIKE ?)';
                    $params = [$like, $like];
                }
                break;
            default:
                return 0;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getDeletedPaginated(string $entity, int $limit = 15, int $offset = 0, string $search = ''): array
    {
        if (!in_array($entity, self::ALLOWED_ENTITIES, true)) {
            return [];
        }
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $search = trim($search);
        $like = '%' . $search . '%';
        $strParams = [];

        switch ($entity) {
            case 'users':
                $sql = 'SELECT id, username, full_name, role, created_at FROM users WHERE is_deleted = 1';
                if ($search !== '') {
                    $sql .= ' AND (full_name LIKE ? OR username LIKE ? OR role LIKE ?)';
                    $strParams = [$like, $like, $like];
                }
                $sql .= ' ORDER BY id DESC LIMIT ? OFFSET ?';
                break;
            case 'classrooms':
                $sql = 'SELECT id, class_name FROM classrooms WHERE is_deleted = 1';
                if ($search !== '') {
                    $sql .= ' AND class_name LIKE ?';
                    $strParams = [$like];
                }
                $sql .= ' ORDER BY id DESC LIMIT ? OFFSET ?';
                break;
            case 'subjects':
                $sql = 'SELECT id, subject_name FROM subjects WHERE is_deleted = 1';
                if ($search !== '') {
                    $sql .= ' AND subject_name LIKE ?';
                    $strParams = [$like];
                }
                $sql .= ' ORDER BY id DESC LIMIT ? OFFSET ?';
                break;
            case 'academic_years':
                $sql = 'SELECT id, year_name, semester FROM academic_years WHERE is_deleted = 1';
                if ($search !== '') {
                    $sql .= ' AND (year_name LIKE ? OR semester LIKE ?)';
                    $strParams = [$like, $like];
                }
                $sql .= ' ORDER BY id DESC LIMIT ? OFFSET ?';
                break;
            default:
                return [];
        }

        $stmt = $this->db->prepare($sql);
        $idx = 1;
        foreach ($strParams as $v) {
            $stmt->bindValue($idx++, $v, \PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $limit, \PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Memulihkan satu baris data terhapus lunak (is_deleted = 0).
     *
     * @return array{ok: bool, message: string}
     */
    public function restore(string $entity, int $id): array
    {
        if (!in_array($entity, self::ALLOWED_ENTITIES, true) || $id <= 0) {
            return ['ok' => false, 'message' => 'Entitas atau ID data tidak valid.'];
        }

        $sql = match ($entity) {
            'users' => 'UPDATE users SET is_deleted = 0 WHERE id = ? AND is_deleted = 1',
            'classrooms' => 'UPDATE classrooms SET is_deleted = 0 WHERE id = ? AND is_deleted = 1',
            'subjects' => 'UPDATE subjects SET is_deleted = 0 WHERE id = ? AND is_deleted = 1',
            'academic_years' => 'UPDATE academic_years SET is_deleted = 0, is_active = 0 WHERE id = ? AND is_deleted = 1',
        };

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            if ($stmt->rowCount() > 0) {
                return ['ok' => true, 'message' => 'Data berhasil dipulihkan.'];
            }
            return ['ok' => false, 'message' => 'Data tidak ditemukan atau sudah dalam status aktif.'];
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return ['ok' => false, 'message' => 'Gagal memulihkan: sudah ada data aktif dengan identitas/nama yang sama.'];
            }
            error_log('RestoreDataModel::restore gagal: ' . $e->getCode());
            return ['ok' => false, 'message' => 'Terjadi kesalahan saat memulihkan data.'];
        }
    }
}
