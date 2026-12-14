<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class AcademicyearsModel
{
    private const ALLOWED_SEMESTERS = ['Ganjil', 'Genap'];

    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getActiveId(): int
    {
        $stmt = $this->db->query(
            'SELECT id FROM academic_years WHERE is_deleted = 0 AND is_active = 1 ORDER BY id DESC LIMIT 1'
        );
        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : 0;
    }

    public function getAcademicYears(): array
    {
        $stmt = $this->db->query(
            'SELECT id, year_name, semester, is_active, is_deleted
             FROM academic_years
             WHERE is_deleted = 0
             ORDER BY is_active DESC, id DESC'
        );
        return $stmt->fetchAll();
    }

    public function getById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT id, year_name, semester, is_active, is_deleted FROM academic_years WHERE id = ? AND is_deleted = 0 LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getActiveAcademicYears(): array|false
    {
        $stmt = $this->db->query(
            'SELECT id, year_name, semester, is_active, is_deleted
             FROM academic_years
             WHERE is_deleted = 0 AND is_active = 1
             ORDER BY id DESC
             LIMIT 1'
        );
        return $stmt->fetch();
    }

    public function countInactive(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) AS total FROM academic_years WHERE is_deleted = 0 AND is_active = 0');
        $row = $stmt->fetch();
        return (int) ($row['total'] ?? 0);
    }

    public function create(array $data): bool
    {
        $yearName = trim((string) ($data['year_name'] ?? ''));
        $semester = trim((string) ($data['semester'] ?? ''));

        if ($yearName === '' || mb_strlen($yearName) > 20 || !in_array($semester, self::ALLOWED_SEMESTERS, true)) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            // Nonaktifkan seluruh periode lama sebelum mengaktifkan periode baru (tepat satu aktif)
            $this->db->exec('UPDATE academic_years SET is_active = 0 WHERE is_active = 1');

            $stmt = $this->db->prepare(
                'INSERT INTO academic_years (year_name, semester, is_active, is_deleted) VALUES (?, ?, 1, 0)'
            );
            $stmt->execute([$yearName, $semester]);

            $this->db->commit();
            return true;
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('AcademicyearsModel::create gagal: ' . $e->getCode());
            return false;
        }
    }

    public function update(int $id, array $data): bool
    {
        $yearName = trim((string) ($data['year_name'] ?? ''));
        $semester = trim((string) ($data['semester'] ?? ''));

        if ($id <= 0 || $yearName === '' || mb_strlen($yearName) > 20 || !in_array($semester, self::ALLOWED_SEMESTERS, true)) {
            return false;
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE academic_years SET year_name = ?, semester = ? WHERE id = ? AND is_deleted = 0'
            );
            $stmt->execute([$yearName, $semester, $id]);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('AcademicyearsModel::update gagal: ' . $e->getCode());
            return false;
        }
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            $target = $this->getById($id);
            if (!$target) {
                $this->db->rollBack();
                return false;
            }

            // Tahun ajaran aktif tidak boleh dihapus langsung agar sistem selalu memiliki periode aktif
            if ((int) $target['is_active'] === 1) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                'UPDATE academic_years SET is_deleted = 1, is_active = 0 WHERE id = ? AND is_deleted = 0 AND is_active = 0'
            );
            $stmt->execute([$id]);

            $this->db->commit();
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('AcademicyearsModel::delete gagal: ' . $e->getCode());
            return false;
        }
    }
}
