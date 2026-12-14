<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class ClassroomModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function countClassrooms(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) AS total FROM classrooms WHERE is_deleted = 0');
        $result = $stmt->fetch();
        return (int) ($result['total'] ?? 0);
    }

    public function countClassroomsByGrade(string $grade): int
    {
        $grade = trim($grade);
        $stmt = $this->db->prepare(
            'SELECT COUNT(DISTINCT sc.student_id) AS total
             FROM student_classes sc
             JOIN users u ON u.id = sc.student_id AND u.is_deleted = 0 AND u.role = "Siswa"
             JOIN classrooms c ON sc.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON sc.academic_year_id = ay.id AND ay.is_active = 1 AND ay.is_deleted = 0
             WHERE (c.class_name = ? OR c.class_name LIKE ? OR c.class_name LIKE ?)'
        );
        $stmt->execute([$grade, $grade . ' %', $grade . '-%']);
        $result = $stmt->fetch();
        return (int) ($result['total'] ?? 0);
    }

    public function getClass(): array
    {
        $stmt = $this->db->query('SELECT id, class_name, is_deleted FROM classrooms WHERE is_deleted = 0 ORDER BY class_name ASC');
        return $stmt->fetchAll();
    }

    public function getById(int $id): array|false
    {
        $stmt = $this->db->prepare('SELECT id, class_name, is_deleted FROM classrooms WHERE id = ? AND is_deleted = 0 LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(array $data): bool
    {
        $className = trim((string) ($data['class_name'] ?? ''));
        if ($className === '' || mb_strlen($className) > 20) {
            return false;
        }

        try {
            $stmt = $this->db->prepare('INSERT INTO classrooms (class_name) VALUES (?)');
            return $stmt->execute([$className]);
        } catch (\PDOException $e) {
            error_log('ClassroomModel::create gagal: ' . $e->getCode());
            return false;
        }
    }

    public function update(int $id, array $data): bool
    {
        $className = trim((string) ($data['class_name'] ?? ''));
        if ($id <= 0 || $className === '' || mb_strlen($className) > 20) {
            return false;
        }

        try {
            $stmt = $this->db->prepare('UPDATE classrooms SET class_name = ? WHERE id = ? AND is_deleted = 0');
            $stmt->execute([$className, $id]);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('ClassroomModel::update gagal: ' . $e->getCode());
            return false;
        }
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        try {
            $stmt = $this->db->prepare('UPDATE classrooms SET is_deleted = 1 WHERE id = ? AND is_deleted = 0');
            $stmt->execute([$id]);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('ClassroomModel::delete gagal: ' . $e->getCode());
            return false;
        }
    }
}
