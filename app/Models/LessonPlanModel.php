<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class LessonPlanModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * @return array{total: int, subjects: int}
     */
    public function getStatsByAcademicYear(int $academicYearId): array
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) AS total, COUNT(DISTINCT lp.subject_id) AS subjects
             FROM lesson_plans lp
             JOIN subjects s ON lp.subject_id = s.id AND s.is_deleted = 0
             JOIN academic_years ay ON lp.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE ay.id = ?'
        );
        $stmt->execute([$academicYearId]);
        $row = $stmt->fetch() ?: [];
        return [
            'total' => (int) ($row['total'] ?? 0),
            'subjects' => (int) ($row['subjects'] ?? 0),
        ];
    }

    public function countFiltered(int $academicYearId, int $subjectId = 0, string $search = ''): int
    {
        $sql = 'SELECT COUNT(*)
                FROM lesson_plans lp
                JOIN subjects s ON lp.subject_id = s.id AND s.is_deleted = 0
                JOIN academic_years ay ON lp.academic_year_id = ay.id AND ay.is_deleted = 0
                LEFT JOIN users u ON lp.admin_id = u.id AND u.is_deleted = 0
                WHERE ay.id = ?';
        $params = [$academicYearId];
        if ($subjectId > 0) {
            $sql .= ' AND lp.subject_id = ?';
            $params[] = $subjectId;
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (s.subject_name LIKE ? OR COALESCE(u.full_name, \'\') LIKE ?)';
            array_push($params, $like, $like);
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getPaginated(
        int $academicYearId,
        int $limit = 15,
        int $offset = 0,
        int $subjectId = 0,
        string $search = ''
    ): array {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        $sql = 'SELECT lp.id, lp.subject_id, lp.admin_id, lp.file_path, lp.academic_year_id, lp.created_at,
                       s.subject_name, ay.year_name, ay.semester,
                       COALESCE(u.full_name, \'Admin\') AS uploader_name
                FROM lesson_plans lp
                JOIN subjects s ON lp.subject_id = s.id AND s.is_deleted = 0
                JOIN academic_years ay ON lp.academic_year_id = ay.id AND ay.is_deleted = 0
                LEFT JOIN users u ON lp.admin_id = u.id AND u.is_deleted = 0
                WHERE ay.id = ?';
        $intParams = [$academicYearId];
        $strParams = [];
        if ($subjectId > 0) {
            $sql .= ' AND lp.subject_id = ?';
            $intParams[] = $subjectId;
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (s.subject_name LIKE ? OR COALESCE(u.full_name, \'\') LIKE ?)';
            array_push($strParams, $like, $like);
        }
        $sql .= ' ORDER BY lp.created_at DESC, lp.id DESC LIMIT ? OFFSET ?';
        $stmt = $this->db->prepare($sql);
        $idx = 1;
        foreach ($intParams as $v) {
            $stmt->bindValue($idx++, $v, \PDO::PARAM_INT);
        }
        foreach ($strParams as $v) {
            $stmt->bindValue($idx++, $v, \PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $limit, \PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT lp.*, s.subject_name, ay.year_name, ay.semester
             FROM lesson_plans lp
             JOIN subjects s ON lp.subject_id = s.id AND s.is_deleted = 0
             JOIN academic_years ay ON lp.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE lp.id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(int $subjectId, int $adminId, string $filePath, int $academicYearId): int
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO lesson_plans (subject_id, admin_id, file_path, academic_year_id)
                 VALUES (?, ?, ?, ?)'
            );
            $ok = $stmt->execute([$subjectId, $adminId, $filePath, $academicYearId]);
            return $ok ? (int) $this->db->lastInsertId() : 0;
        } catch (\PDOException $e) {
            error_log('LessonPlanModel::create gagal: ' . $e->getCode());
            return 0;
        }
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM lesson_plans WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Daftar RPP bagi Guru (hanya mata pelajaran yang diampu guru pada semester tersebut).
     */
    public function countForTeacher(int $teacherId, int $academicYearId, string $search = ''): int
    {
        $sql = 'SELECT COUNT(DISTINCT lp.id)
                FROM lesson_plans lp
                JOIN subjects s ON lp.subject_id = s.id AND s.is_deleted = 0
                JOIN academic_years ay ON lp.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN teacher_assignments ta ON ta.subject_id = lp.subject_id AND ta.academic_year_id = lp.academic_year_id
                WHERE ta.teacher_id = ? AND ay.id = ?';
        $params = [$teacherId, $academicYearId];
        $search = trim($search);
        if ($search !== '') {
            $sql .= ' AND s.subject_name LIKE ?';
            $params[] = '%' . $search . '%';
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getForTeacherPaginated(
        int $teacherId,
        int $academicYearId,
        int $limit = 12,
        int $offset = 0,
        string $search = ''
    ): array {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        $sql = 'SELECT DISTINCT lp.id, lp.subject_id, lp.file_path, lp.academic_year_id, lp.created_at,
                       s.subject_name, ay.year_name, ay.semester,
                       COALESCE(u.full_name, \'Admin\') AS uploader_name
                FROM lesson_plans lp
                JOIN subjects s ON lp.subject_id = s.id AND s.is_deleted = 0
                JOIN academic_years ay ON lp.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN teacher_assignments ta ON ta.subject_id = lp.subject_id AND ta.academic_year_id = lp.academic_year_id
                LEFT JOIN users u ON lp.admin_id = u.id AND u.is_deleted = 0
                WHERE ta.teacher_id = ? AND ay.id = ?';
        $strParams = [];
        $search = trim($search);
        if ($search !== '') {
            $sql .= ' AND s.subject_name LIKE ?';
            $strParams[] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY lp.created_at DESC, lp.id DESC LIMIT ? OFFSET ?';
        $stmt = $this->db->prepare($sql);
        $idx = 1;
        $stmt->bindValue($idx++, $teacherId, \PDO::PARAM_INT);
        $stmt->bindValue($idx++, $academicYearId, \PDO::PARAM_INT);
        foreach ($strParams as $v) {
            $stmt->bindValue($idx++, $v, \PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $limit, \PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getByIdForTeacher(int $id, int $teacherId): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT lp.*, s.subject_name, ay.year_name, ay.semester
             FROM lesson_plans lp
             JOIN subjects s ON lp.subject_id = s.id AND s.is_deleted = 0
             JOIN academic_years ay ON lp.academic_year_id = ay.id AND ay.is_deleted = 0
             JOIN teacher_assignments ta ON ta.subject_id = lp.subject_id AND ta.academic_year_id = lp.academic_year_id
             WHERE lp.id = ? AND ta.teacher_id = ?
             LIMIT 1'
        );
        $stmt->execute([$id, $teacherId]);
        return $stmt->fetch();
    }
}
