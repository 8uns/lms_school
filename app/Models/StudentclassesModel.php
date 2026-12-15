<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class StudentclassesModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getStudentCountPerClasssYearId(int $academicYearId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                cr.id AS classroom_id,
                cr.class_name,
                ? AS active_academic_year_id,
                COUNT(u.id) AS total_students
             FROM classrooms cr
             LEFT JOIN student_classes sc
                ON cr.id = sc.classroom_id AND sc.academic_year_id = ?
             LEFT JOIN users u
                ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
             WHERE cr.is_deleted = 0
             GROUP BY cr.id, cr.class_name
             ORDER BY cr.class_name ASC"
        );
        $stmt->execute([$academicYearId, $academicYearId]);
        return $stmt->fetchAll();
    }

    public function getStudentCountPerClasssYearActive(): array
    {
        $stmt = $this->db->query(
            "SELECT
                cr.id AS classroom_id,
                cr.class_name,
                (SELECT id FROM academic_years WHERE is_active = 1 AND is_deleted = 0 ORDER BY id DESC LIMIT 1) AS active_academic_year_id,
                COUNT(u.id) AS total_students
             FROM classrooms cr
             LEFT JOIN student_classes sc
                ON cr.id = sc.classroom_id
                AND sc.academic_year_id = (
                    SELECT id FROM academic_years WHERE is_active = 1 AND is_deleted = 0 ORDER BY id DESC LIMIT 1
                )
             LEFT JOIN users u
                ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
             WHERE cr.is_deleted = 0
             GROUP BY cr.id, cr.class_name
             ORDER BY cr.class_name ASC"
        );
        return $stmt->fetchAll();
    }

    public function getStudentInClassroom(int $classroomId, int $academicYearId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                sc.id AS student_classe_id,
                sc.student_id AS student_id,
                u.username AS nisn,
                u.full_name AS full_name
             FROM student_classes sc
             JOIN classrooms cs ON sc.classroom_id = cs.id AND cs.is_deleted = 0
             JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
             JOIN academic_years ay ON sc.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE cs.id = ? AND ay.id = ?
             ORDER BY u.full_name ASC"
        );
        $stmt->execute([$classroomId, $academicYearId]);
        return $stmt->fetchAll();
    }

    public function countStudentInClassroomFiltered(int $classroomId, int $academicYearId, string $search = ''): int
    {
        $sql = "SELECT COUNT(*)
                FROM student_classes sc
                JOIN classrooms cs ON sc.classroom_id = cs.id AND cs.is_deleted = 0
                JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
                JOIN academic_years ay ON sc.academic_year_id = ay.id AND ay.is_deleted = 0
                WHERE cs.id = ? AND ay.id = ?";
        $params = [$classroomId, $academicYearId];
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (u.full_name LIKE ? OR u.username LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getStudentInClassroomPaginated(
        int $classroomId,
        int $academicYearId,
        int $limit = 15,
        int $offset = 0,
        string $search = ''
    ): array {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $sql = "SELECT
                    sc.id AS student_classe_id,
                    sc.student_id AS student_id,
                    u.username AS nisn,
                    u.full_name AS full_name
                 FROM student_classes sc
                 JOIN classrooms cs ON sc.classroom_id = cs.id AND cs.is_deleted = 0
                 JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
                 JOIN academic_years ay ON sc.academic_year_id = ay.id AND ay.is_deleted = 0
                 WHERE cs.id = ? AND ay.id = ?";
        $search = trim($search);
        $extra = [];
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (u.full_name LIKE ? OR u.username LIKE ?)';
            $extra = [$like, $like];
        }
        $sql .= ' ORDER BY u.full_name ASC LIMIT ? OFFSET ?';
        $stmt = $this->db->prepare($sql);
        $idx = 1;
        $stmt->bindValue($idx++, $classroomId, \PDO::PARAM_INT);
        $stmt->bindValue($idx++, $academicYearId, \PDO::PARAM_INT);
        foreach ($extra as $p) {
            $stmt->bindValue($idx++, $p, \PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $limit, \PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getStudentClassroom(int $studentId, int $academicYearId): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT
                sc.id AS student_class_id,
                sc.classroom_id,
                sc.academic_year_id,
                c.class_name
             FROM student_classes sc
             JOIN classrooms c ON sc.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON sc.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE sc.student_id = ? AND sc.academic_year_id = ?
             LIMIT 1"
        );
        $stmt->execute([$studentId, $academicYearId]);
        return $stmt->fetch();
    }

    /**
     * Mengambil daftar siswa aktif yang belum tergabung ke rombel pada semester tertentu.
     */
    public function getStudentDontHaveClassroom(int $academicYearId = 0): array
    {
        if ($academicYearId > 0) {
            $stmt = $this->db->prepare(
                "SELECT u.id AS student_id, u.username AS nisn, u.full_name AS full_name
                 FROM users u
                 LEFT JOIN student_classes sc
                    ON u.id = sc.student_id AND sc.academic_year_id = ?
                 WHERE sc.id IS NULL AND u.role = 'Siswa' AND u.is_deleted = 0
                 ORDER BY u.full_name ASC
                 LIMIT 200"
            );
            $stmt->execute([$academicYearId]);
            return $stmt->fetchAll();
        }

        $stmt = $this->db->query(
            "SELECT u.id AS student_id, u.username AS nisn, u.full_name AS full_name
             FROM users u
             LEFT JOIN student_classes sc
                ON u.id = sc.student_id
                AND sc.academic_year_id = (
                    SELECT id FROM academic_years WHERE is_active = 1 AND is_deleted = 0 ORDER BY id DESC LIMIT 1
                )
             WHERE sc.id IS NULL AND u.role = 'Siswa' AND u.is_deleted = 0
             ORDER BY u.full_name ASC
             LIMIT 200"
        );
        return $stmt->fetchAll();
    }

    public function getStudentsByAcademicYear(int $academicYearId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                sc.id AS student_class_id,
                u.id AS student_id,
                u.username AS nisn,
                u.full_name,
                c.id AS classroom_id,
                c.class_name,
                CONCAT(ay.year_name, ' - ', ay.semester) AS academic_year_label
             FROM student_classes sc
             JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
             JOIN classrooms c ON sc.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON sc.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE sc.academic_year_id = ?
             ORDER BY c.class_name ASC, u.full_name ASC"
        );
        $stmt->execute([$academicYearId]);
        return $stmt->fetchAll();
    }

    public function getStudentCountByAcademicYear(int $academicYearId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT sc.student_id) AS total
             FROM student_classes sc
             JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
             JOIN classrooms c ON sc.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON sc.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE sc.academic_year_id = ?"
        );
        $stmt->execute([$academicYearId]);
        $row = $stmt->fetch();
        return (int) ($row['total'] ?? 0);
    }

    public function getActiveStudentsByGrade(string $grade, int $academicYearId): int
    {
        $grade = trim($grade);
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT sc.student_id) AS total
             FROM student_classes sc
             JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
             JOIN classrooms c ON sc.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON sc.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE sc.academic_year_id = ?
               AND (c.class_name = ? OR c.class_name LIKE ? OR c.class_name LIKE ?)"
        );
        $stmt->execute([$academicYearId, $grade, $grade . ' %', $grade . '-%']);
        $row = $stmt->fetch();
        return (int) ($row['total'] ?? 0);
    }

    public function getById(int $id): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM student_classes WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(array $data): bool
    {
        $studentId = (int) ($data['student_id'] ?? 0);
        $classroomId = (int) ($data['classroom_id'] ?? 0);
        $academicYearId = (int) ($data['academic_year_id'] ?? 0);

        if ($studentId <= 0 || $classroomId <= 0 || $academicYearId <= 0) {
            return false;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO student_classes (student_id, classroom_id, academic_year_id) VALUES (?, ?, ?)'
            );
            return $stmt->execute([$studentId, $classroomId, $academicYearId]);
        } catch (\PDOException $e) {
            error_log('StudentclassesModel::create gagal: ' . $e->getCode());
            return false;
        }
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        try {
            $stmt = $this->db->prepare('DELETE FROM student_classes WHERE id = ?');
            $stmt->execute([$id]);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('StudentclassesModel::delete gagal: ' . $e->getCode());
            return false;
        }
    }

    /**
     * Duplikasi seluruh rombel siswa aktif dari satu semester ke semester lain (idempoten via UNIQUE).
     */
    public function duplicateFromAcademicYear(int $sourceAyId, int $targetAyId): int
    {
        if ($sourceAyId <= 0 || $targetAyId <= 0 || $sourceAyId === $targetAyId) {
            return 0;
        }

        try {
            $stmt = $this->db->prepare(
                "INSERT IGNORE INTO student_classes (student_id, classroom_id, academic_year_id)
                 SELECT sc.student_id, sc.classroom_id, ?
                 FROM student_classes sc
                 JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
                 JOIN classrooms c ON sc.classroom_id = c.id AND c.is_deleted = 0
                 JOIN academic_years ay ON sc.academic_year_id = ay.id AND ay.is_deleted = 0
                 WHERE sc.academic_year_id = ?"
            );
            $stmt->execute([$targetAyId, $sourceAyId]);
            return $stmt->rowCount();
        } catch (\PDOException $e) {
            error_log('StudentclassesModel::duplicateFromAcademicYear gagal: ' . $e->getCode());
            return 0;
        }
    }

    public function countRecapStudentsFiltered(int $academicYearId, int $classroomId = 0, string $search = ''): int
    {
        if ($academicYearId <= 0) {
            return 0;
        }
        $sql = "SELECT COUNT(*)
                FROM student_classes sc
                JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
                JOIN classrooms c ON sc.classroom_id = c.id AND c.is_deleted = 0
                JOIN academic_years ay ON sc.academic_year_id = ay.id AND ay.is_deleted = 0
                WHERE sc.academic_year_id = ?";
        $params = [$academicYearId];
        if ($classroomId > 0) {
            $sql .= ' AND sc.classroom_id = ?';
            $params[] = $classroomId;
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (u.full_name LIKE ? OR u.username LIKE ? OR c.class_name LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getRecapStudentsPaginated(
        int $academicYearId,
        int $limit = 15,
        int $offset = 0,
        int $classroomId = 0,
        string $search = ''
    ): array {
        if ($academicYearId <= 0) {
            return [];
        }
        $limit = max(1, min(2000, $limit));
        $offset = max(0, $offset);

        $sql = "SELECT u.username AS nisn, u.full_name, c.class_name, ay.year_name, ay.semester
                FROM student_classes sc
                JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
                JOIN classrooms c ON sc.classroom_id = c.id AND c.is_deleted = 0
                JOIN academic_years ay ON sc.academic_year_id = ay.id AND ay.is_deleted = 0
                WHERE sc.academic_year_id = ?";
        $intParams = [$academicYearId];
        $strParams = [];
        if ($classroomId > 0) {
            $sql .= ' AND sc.classroom_id = ?';
            $intParams[] = $classroomId;
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (u.full_name LIKE ? OR u.username LIKE ? OR c.class_name LIKE ?)';
            array_push($strParams, $like, $like, $like);
        }
        $sql .= ' ORDER BY c.class_name ASC, u.full_name ASC LIMIT ? OFFSET ?';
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
}
