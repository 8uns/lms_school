<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class TeacherassignmentsModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function countAssignedTeachers(): int
    {
        $stmt = $this->db->query(
            'SELECT COUNT(DISTINCT ta.teacher_id) AS total
             FROM teacher_assignments ta
             JOIN users u ON ta.teacher_id = u.id AND u.is_deleted = 0 AND u.role = "Guru"
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_active = 1 AND ay.is_deleted = 0'
        );
        $result = $stmt->fetch();
        return (int) ($result['total'] ?? 0);
    }

    public function hasAssignment(int $teacherId, int $subjectId, int $classroomId, int $academicYearId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1
             FROM teacher_assignments ta
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE ta.teacher_id = ?
               AND ta.subject_id = ?
               AND ta.classroom_id = ?
               AND ta.academic_year_id = ?
             LIMIT 1'
        );
        $stmt->execute([$teacherId, $subjectId, $classroomId, $academicYearId]);
        return (bool) $stmt->fetchColumn();
    }

    public function getTeacherAssignments(): array
    {
        $stmt = $this->db->query(
            "SELECT
                ta.id AS assignment_id,
                ta.teacher_id,
                ta.subject_id,
                ta.classroom_id,
                ta.academic_year_id,
                u.full_name AS teacher_name,
                s.subject_name,
                c.class_name,
                CONCAT(ay.year_name, ' (', ay.semester, ')') AS period_name,
                ay.is_active AS is_current_period
             FROM teacher_assignments ta
             JOIN users u ON ta.teacher_id = u.id
             JOIN subjects s ON ta.subject_id = s.id
             JOIN classrooms c ON ta.classroom_id = c.id
             JOIN academic_years ay ON ta.academic_year_id = ay.id
             WHERE u.is_deleted = 0
               AND u.role = 'Guru'
               AND s.is_deleted = 0
               AND c.is_deleted = 0
               AND ay.is_deleted = 0
               AND ay.is_active = 1
             ORDER BY u.full_name ASC"
        );
        return $stmt->fetchAll();
    }

    public function getTeacherAssignmentsByAcademicyear(int $id = 0): array
    {
        if ($id > 0) {
            $stmt = $this->db->prepare(
                "SELECT
                    ta.id AS assignment_id,
                    ta.teacher_id,
                    ta.subject_id,
                    ta.classroom_id,
                    ta.academic_year_id,
                    u.full_name AS teacher_name,
                    s.subject_name,
                    c.class_name,
                    CONCAT(ay.year_name, ' (', ay.semester, ')') AS period_name,
                    ay.is_active AS is_current_period
                 FROM teacher_assignments ta
                 JOIN users u ON ta.teacher_id = u.id
                 JOIN subjects s ON ta.subject_id = s.id
                 JOIN classrooms c ON ta.classroom_id = c.id
                 JOIN academic_years ay ON ta.academic_year_id = ay.id
                 WHERE u.is_deleted = 0
                   AND u.role = 'Guru'
                   AND s.is_deleted = 0
                   AND c.is_deleted = 0
                   AND ay.is_deleted = 0
                   AND ay.id = ?
                 ORDER BY u.full_name ASC"
            );
            $stmt->execute([$id]);
            return $stmt->fetchAll();
        }

        return $this->getTeacherAssignments();
    }

    /**
     * Ringkasan statistik penugasan pada satu semester (1 query agregasi).
     *
     * @return array{total: int, teachers: int, subjects: int}
     */
    public function getStatsByAcademicYear(int $academicYearId): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total,
                    COUNT(DISTINCT ta.teacher_id) AS teachers,
                    COUNT(DISTINCT ta.subject_id) AS subjects
             FROM teacher_assignments ta
             JOIN users u ON ta.teacher_id = u.id AND u.is_deleted = 0 AND u.role = 'Guru'
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE ay.id = ?"
        );
        $stmt->execute([$academicYearId]);
        $row = $stmt->fetch() ?: [];
        return [
            'total' => (int) ($row['total'] ?? 0),
            'teachers' => (int) ($row['teachers'] ?? 0),
            'subjects' => (int) ($row['subjects'] ?? 0),
        ];
    }

    public function countByAcademicYearFiltered(int $academicYearId, string $search = ''): int
    {
        $sql = "SELECT COUNT(*)
                FROM teacher_assignments ta
                JOIN users u ON ta.teacher_id = u.id AND u.is_deleted = 0 AND u.role = 'Guru'
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                WHERE ay.id = ?";
        $params = [$academicYearId];
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (u.full_name LIKE ? OR s.subject_name LIKE ? OR c.class_name LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getPaginatedByAcademicYear(int $academicYearId, int $limit = 15, int $offset = 0, string $search = ''): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $sql = "SELECT
                    ta.id AS assignment_id,
                    ta.teacher_id,
                    ta.subject_id,
                    ta.classroom_id,
                    ta.academic_year_id,
                    u.full_name AS teacher_name,
                    s.subject_name,
                    c.class_name,
                    CONCAT(ay.year_name, ' (', ay.semester, ')') AS period_name,
                    ay.is_active AS is_current_period
                 FROM teacher_assignments ta
                 JOIN users u ON ta.teacher_id = u.id AND u.is_deleted = 0 AND u.role = 'Guru'
                 JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                 JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                 JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                 WHERE ay.id = ?";
        $params = [$academicYearId];
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (u.full_name LIKE ? OR s.subject_name LIKE ? OR c.class_name LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $sql .= ' ORDER BY u.full_name ASC, c.class_name ASC LIMIT ? OFFSET ?';
        $stmt = $this->db->prepare($sql);
        $idx = 1;
        $stmt->bindValue($idx++, $academicYearId, \PDO::PARAM_INT);
        for ($i = 1; $i < count($params); $i++) {
            $stmt->bindValue($idx++, $params[$i], \PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $limit, \PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById(int $id): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM teacher_assignments WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(array $data): bool
    {
        $teacherId = (int) ($data['teacher_id'] ?? 0);
        $subjectId = (int) ($data['subject_id'] ?? 0);
        $classroomId = (int) ($data['classroom_id'] ?? 0);
        $academicYearId = (int) ($data['academic_year_id'] ?? 0);

        if ($teacherId <= 0 || $subjectId <= 0 || $classroomId <= 0 || $academicYearId <= 0) {
            return false;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO teacher_assignments (teacher_id, subject_id, classroom_id, academic_year_id)
                 VALUES (?, ?, ?, ?)'
            );
            return $stmt->execute([$teacherId, $subjectId, $classroomId, $academicYearId]);
        } catch (\PDOException $e) {
            error_log('TeacherassignmentsModel::create gagal: ' . $e->getCode());
            return false;
        }
    }

    public function update(int $id, array $data): bool
    {
        $teacherId = (int) ($data['teacher_id'] ?? 0);
        $subjectId = (int) ($data['subject_id'] ?? 0);
        $classroomId = (int) ($data['classroom_id'] ?? 0);
        $academicYearId = (int) ($data['academic_year_id'] ?? 0);

        if ($id <= 0 || $teacherId <= 0 || $subjectId <= 0 || $classroomId <= 0 || $academicYearId <= 0) {
            return false;
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE teacher_assignments
                 SET teacher_id = ?, subject_id = ?, classroom_id = ?, academic_year_id = ?
                 WHERE id = ?'
            );
            return $stmt->execute([$teacherId, $subjectId, $classroomId, $academicYearId, $id]);
        } catch (\PDOException $e) {
            error_log('TeacherassignmentsModel::update gagal: ' . $e->getCode());
            return false;
        }
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        try {
            $stmt = $this->db->prepare('DELETE FROM teacher_assignments WHERE id = ?');
            $stmt->execute([$id]);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('TeacherassignmentsModel::delete gagal: ' . $e->getCode());
            return false;
        }
    }

    public function isDuplicate(array $data): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM teacher_assignments
             WHERE teacher_id = ? AND subject_id = ? AND classroom_id = ? AND academic_year_id = ?
             LIMIT 1'
        );
        $stmt->execute([
            (int) ($data['teacher_id'] ?? 0),
            (int) ($data['subject_id'] ?? 0),
            (int) ($data['classroom_id'] ?? 0),
            (int) ($data['academic_year_id'] ?? 0),
        ]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Duplikasi penugasan guru aktif dari satu semester ke semester lain (idempoten via UNIQUE).
     */
    public function duplicateFromAcademicYear(int $sourceAyId, int $targetAyId): int
    {
        if ($sourceAyId <= 0 || $targetAyId <= 0 || $sourceAyId === $targetAyId) {
            return 0;
        }

        try {
            $stmt = $this->db->prepare(
                "INSERT IGNORE INTO teacher_assignments (teacher_id, subject_id, classroom_id, academic_year_id)
                 SELECT ta.teacher_id, ta.subject_id, ta.classroom_id, ?
                 FROM teacher_assignments ta
                 JOIN users u ON ta.teacher_id = u.id AND u.is_deleted = 0 AND u.role = 'Guru'
                 JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                 JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                 JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                 WHERE ta.academic_year_id = ?"
            );
            $stmt->execute([$targetAyId, $sourceAyId]);
            return $stmt->rowCount();
        } catch (\PDOException $e) {
            error_log('TeacherassignmentsModel::duplicateFromAcademicYear gagal: ' . $e->getCode());
            return 0;
        }
    }
}
