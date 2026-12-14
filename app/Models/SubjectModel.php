<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class SubjectModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function countSubjects(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) AS total FROM subjects WHERE is_deleted = 0');
        $result = $stmt->fetch();
        return (int) ($result['total'] ?? 0);
    }

    public function countDeleted(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) AS total FROM subjects WHERE is_deleted = 1');
        $result = $stmt->fetch();
        return (int) ($result['total'] ?? 0);
    }

    public function getSubjects(): array
    {
        $stmt = $this->db->query(
            'SELECT s.id, s.subject_name, s.is_deleted,
                    COUNT(DISTINCT ta.teacher_id) AS teacher_count
             FROM subjects s
             LEFT JOIN teacher_assignments ta ON ta.subject_id = s.id
                 AND ta.academic_year_id = (
                     SELECT id FROM academic_years WHERE is_active = 1 AND is_deleted = 0 ORDER BY id DESC LIMIT 1
                 )
             LEFT JOIN users u ON u.id = ta.teacher_id AND u.is_deleted = 0 AND u.role = "Guru"
             WHERE s.is_deleted = 0
             GROUP BY s.id, s.subject_name, s.is_deleted
             ORDER BY s.subject_name ASC'
        );
        return $stmt->fetchAll();
    }

    public function getById(int $id): array|false
    {
        $stmt = $this->db->prepare('SELECT id, subject_name, is_deleted FROM subjects WHERE id = ? AND is_deleted = 0 LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(array $data): bool
    {
        $subjectName = trim((string) ($data['subject_name'] ?? ''));
        if ($subjectName === '' || mb_strlen($subjectName) > 100) {
            return false;
        }

        try {
            $stmt = $this->db->prepare('INSERT INTO subjects (subject_name) VALUES (?)');
            return $stmt->execute([$subjectName]);
        } catch (\PDOException $e) {
            error_log('SubjectModel::create gagal: ' . $e->getCode());
            return false;
        }
    }

    public function update(int $id, array $data): bool
    {
        $subjectName = trim((string) ($data['subject_name'] ?? ''));
        if ($id <= 0 || $subjectName === '' || mb_strlen($subjectName) > 100) {
            return false;
        }

        try {
            $stmt = $this->db->prepare('UPDATE subjects SET subject_name = ? WHERE id = ? AND is_deleted = 0');
            $stmt->execute([$subjectName, $id]);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('SubjectModel::update gagal: ' . $e->getCode());
            return false;
        }
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        try {
            $stmt = $this->db->prepare('UPDATE subjects SET is_deleted = 1 WHERE id = ? AND is_deleted = 0');
            $stmt->execute([$id]);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('SubjectModel::delete gagal: ' . $e->getCode());
            return false;
        }
    }
}
