<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class TeachingMaterialModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function countByTeacher(int $teacherId, int $academicYearId = 0): int
    {
        $sql = 'SELECT COUNT(*)
                FROM teaching_materials tm
                JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                WHERE ta.teacher_id = ?';
        $params = [$teacherId];
        if ($academicYearId > 0) {
            $sql .= ' AND ay.id = ?';
            $params[] = $academicYearId;
        } else {
            $sql .= ' AND ay.is_active = 1';
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array{total: int, publish: int, draft: int}
     */
    public function getStatsByTeacher(int $teacherId, int $academicYearId = 0): array
    {
        $sql = "SELECT COUNT(*) AS total,
                       SUM(CASE WHEN tm.status = 'Publish' THEN 1 ELSE 0 END) AS pub_cnt
                FROM teaching_materials tm
                JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                WHERE ta.teacher_id = ?";
        $params = [$teacherId];
        if ($academicYearId > 0) {
            $sql .= ' AND ay.id = ?';
            $params[] = $academicYearId;
        } else {
            $sql .= ' AND ay.is_active = 1';
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];
        $total = (int) ($row['total'] ?? 0);
        $pub = (int) ($row['pub_cnt'] ?? 0);
        return ['total' => $total, 'publish' => $pub, 'draft' => max(0, $total - $pub)];
    }

    public function countByTeacherFiltered(
        int $teacherId,
        string $search = '',
        string $status = '',
        int $academicYearId = 0
    ): int {
        $sql = 'SELECT COUNT(*)
                FROM teaching_materials tm
                JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                WHERE ta.teacher_id = ?';
        $params = [$teacherId];
        if ($academicYearId > 0) {
            $sql .= ' AND ay.id = ?';
            $params[] = $academicYearId;
        } else {
            $sql .= ' AND ay.is_active = 1';
        }
        if (in_array($status, ['Draft', 'Publish'], true)) {
            $sql .= ' AND tm.status = ?';
            $params[] = $status;
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (tm.title LIKE ? OR s.subject_name LIKE ? OR c.class_name LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getByTeacherPaginated(
        int $teacherId,
        int $limit = 12,
        int $offset = 0,
        string $search = '',
        string $status = '',
        int $academicYearId = 0
    ): array {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        $sql = 'SELECT tm.id, tm.teacher_assignment_id, tm.title, tm.content, tm.file_path, tm.status, tm.created_at,
                       s.subject_name, c.class_name, ay.year_name, ay.semester,
                       (SELECT COUNT(DISTINCT mv.student_id)
                        FROM material_views mv
                        JOIN users vu ON mv.student_id = vu.id AND vu.is_deleted = 0
                        WHERE mv.material_id = tm.id) AS view_count,
                       (SELECT COUNT(*) FROM material_discussions md WHERE md.material_id = tm.id) AS discussion_count
                FROM teaching_materials tm
                JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                WHERE ta.teacher_id = ?';
        $intParams = [$teacherId];
        $strParams = [];

        if ($academicYearId > 0) {
            $sql .= ' AND ay.id = ?';
            $intParams[] = $academicYearId;
        } else {
            $sql .= ' AND ay.is_active = 1';
        }
        if (in_array($status, ['Draft', 'Publish'], true)) {
            $sql .= ' AND tm.status = ?';
            $strParams[] = $status;
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (tm.title LIKE ? OR s.subject_name LIKE ? OR c.class_name LIKE ?)';
            array_push($strParams, $like, $like, $like);
        }

        $sql .= ' ORDER BY tm.created_at DESC, tm.id DESC LIMIT ? OFFSET ?';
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

    public function getByIdForTeacher(int $materialId, int $teacherId): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT tm.*, ta.teacher_id, ta.subject_id, ta.classroom_id, ta.academic_year_id,
                    s.subject_name, c.class_name, ay.year_name, ay.semester,
                    u.full_name AS teacher_name
             FROM teaching_materials tm
             JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
             JOIN users u ON ta.teacher_id = u.id AND u.is_deleted = 0
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE tm.id = ? AND ta.teacher_id = ?
             LIMIT 1'
        );
        $stmt->execute([$materialId, $teacherId]);
        return $stmt->fetch();
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO teaching_materials (teacher_assignment_id, title, content, file_path, status)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $status = ($data['status'] ?? 'Draft') === 'Publish' ? 'Publish' : 'Draft';
            $ok = $stmt->execute([
                (int) $data['teacher_assignment_id'],
                (string) $data['title'],
                (string) $data['content'],
                $data['file_path'] !== '' ? (string) $data['file_path'] : null,
                $status,
            ]);
            return $ok ? (int) $this->db->lastInsertId() : 0;
        } catch (\PDOException $e) {
            error_log('TeachingMaterialModel::create gagal: ' . $e->getCode());
            return 0;
        }
    }

    public function update(int $materialId, int $teacherId, array $data): bool
    {
        try {
            $status = ($data['status'] ?? 'Draft') === 'Publish' ? 'Publish' : 'Draft';
            if (array_key_exists('file_path', $data)) {
                $stmt = $this->db->prepare(
                    'UPDATE teaching_materials tm
                     JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                     SET tm.title = ?, tm.content = ?, tm.file_path = ?, tm.status = ?
                     WHERE tm.id = ? AND ta.teacher_id = ?'
                );
                $stmt->execute([
                    (string) $data['title'],
                    (string) $data['content'],
                    $data['file_path'] !== '' ? (string) $data['file_path'] : null,
                    $status,
                    $materialId,
                    $teacherId,
                ]);
            } else {
                $stmt = $this->db->prepare(
                    'UPDATE teaching_materials tm
                     JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                     SET tm.title = ?, tm.content = ?, tm.status = ?
                     WHERE tm.id = ? AND ta.teacher_id = ?'
                );
                $stmt->execute([
                    (string) $data['title'],
                    (string) $data['content'],
                    $status,
                    $materialId,
                    $teacherId,
                ]);
            }
            return $stmt->rowCount() >= 0;
        } catch (\PDOException $e) {
            error_log('TeachingMaterialModel::update gagal: ' . $e->getCode());
            return false;
        }
    }

    public function toggleStatus(int $materialId, int $teacherId, string $newStatus): bool
    {
        if (!in_array($newStatus, ['Draft', 'Publish'], true)) {
            return false;
        }
        $stmt = $this->db->prepare(
            'UPDATE teaching_materials tm
             JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
             SET tm.status = ?
             WHERE tm.id = ? AND ta.teacher_id = ?'
        );
        $stmt->execute([$newStatus, $materialId, $teacherId]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $materialId, int $teacherId): bool
    {
        $this->db->beginTransaction();
        try {
            $check = $this->getByIdForTeacher($materialId, $teacherId);
            if (!$check) {
                $this->db->rollBack();
                return false;
            }
            $this->db->prepare('DELETE FROM material_views WHERE material_id = ?')->execute([$materialId]);
            $this->db->prepare('DELETE FROM material_discussions WHERE material_id = ?')->execute([$materialId]);
            $del = $this->db->prepare('DELETE FROM teaching_materials WHERE id = ?');
            $del->execute([$materialId]);
            $this->db->commit();
            return $del->rowCount() > 0;
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('TeachingMaterialModel::delete gagal: ' . $e->getCode());
            return false;
        }
    }

    /**
     * Daftar materi Publish untuk siswa sesuai kelas & semester aktif.
     */
    public function countForStudentFiltered(int $studentId, int $academicYearId, string $search = '', int $subjectId = 0): int
    {
        if ($studentId <= 0 || $academicYearId <= 0) {
            return 0;
        }
        $sql = "SELECT COUNT(*)
                FROM teaching_materials tm
                JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                JOIN users u ON ta.teacher_id = u.id AND u.is_deleted = 0
                WHERE sc.student_id = ? AND sc.academic_year_id = ? AND tm.status = 'Publish'";
        $params = [$studentId, $academicYearId];
        if ($subjectId > 0) {
            $sql .= ' AND ta.subject_id = ?';
            $params[] = $subjectId;
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (tm.title LIKE ? OR s.subject_name LIKE ? OR u.full_name LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getForStudentPaginated(
        int $studentId,
        int $academicYearId,
        int $limit = 12,
        int $offset = 0,
        string $search = '',
        int $subjectId = 0
    ): array {
        if ($studentId <= 0 || $academicYearId <= 0) {
            return [];
        }
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        $sql = "SELECT tm.id, tm.title, tm.content, tm.file_path, tm.status, tm.created_at,
                       s.id AS subject_id, s.subject_name, c.class_name, u.full_name AS teacher_name,
                       EXISTS(SELECT 1 FROM material_views mv WHERE mv.material_id = tm.id AND mv.student_id = ?) AS has_viewed,
                       (SELECT COUNT(*) FROM material_discussions md WHERE md.material_id = tm.id) AS discussion_count
                FROM teaching_materials tm
                JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                JOIN users u ON ta.teacher_id = u.id AND u.is_deleted = 0
                WHERE sc.student_id = ? AND sc.academic_year_id = ? AND tm.status = 'Publish'";
        $intParams = [$studentId, $studentId, $academicYearId];
        $strParams = [];

        if ($subjectId > 0) {
            $sql .= ' AND ta.subject_id = ?';
            $intParams[] = $subjectId;
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (tm.title LIKE ? OR s.subject_name LIKE ? OR u.full_name LIKE ?)';
            array_push($strParams, $like, $like, $like);
        }

        $sql .= ' ORDER BY tm.created_at DESC, tm.id DESC LIMIT ? OFFSET ?';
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

    public function getSubjectsForStudent(int $studentId, int $academicYearId): array
    {
        if ($studentId <= 0 || $academicYearId <= 0) {
            return [];
        }
        $stmt = $this->db->prepare(
            "SELECT DISTINCT s.id, s.subject_name
             FROM teaching_materials tm
             JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
             JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             WHERE sc.student_id = ? AND sc.academic_year_id = ? AND tm.status = 'Publish'
             ORDER BY s.subject_name ASC"
        );
        $stmt->execute([$studentId, $academicYearId]);
        return $stmt->fetchAll();
    }

    public function getByIdForStudent(int $materialId, int $studentId): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT tm.*, s.subject_name, c.class_name, u.full_name AS teacher_name,
                    ay.year_name, ay.semester
             FROM teaching_materials tm
             JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
             JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN users u ON ta.teacher_id = u.id AND u.is_deleted = 0
             JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE tm.id = ? AND sc.student_id = ? AND tm.status = 'Publish'
             LIMIT 1"
        );
        $stmt->execute([$materialId, $studentId]);
        return $stmt->fetch();
    }

    /**
     * Mencatat jejak baca siswa (idempoten per siswa agar tidak menumpuk baris ganda saat refresh).
     */
    public function recordViewOnce(int $materialId, int $studentId): void
    {
        if ($materialId <= 0 || $studentId <= 0) {
            return;
        }
        try {
            $check = $this->db->prepare(
                'SELECT 1 FROM material_views WHERE material_id = ? AND student_id = ? LIMIT 1'
            );
            $check->execute([$materialId, $studentId]);
            if ($check->fetchColumn()) {
                return;
            }
            $ins = $this->db->prepare(
                'INSERT INTO material_views (material_id, student_id) VALUES (?, ?)'
            );
            $ins->execute([$materialId, $studentId]);
        } catch (\PDOException $e) {
            error_log('TeachingMaterialModel::recordViewOnce gagal: ' . $e->getCode());
        }
    }

    public function countViewedByStudent(int $studentId, int $academicYearId): int
    {
        if ($studentId <= 0 || $academicYearId <= 0) {
            return 0;
        }
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT mv.material_id)
             FROM material_views mv
             JOIN teaching_materials tm ON mv.material_id = tm.id AND tm.status = 'Publish'
             JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
             WHERE mv.student_id = ? AND ta.academic_year_id = ?"
        );
        $stmt->execute([$studentId, $academicYearId]);
        return (int) $stmt->fetchColumn();
    }

    public function getViewersForMaterial(int $materialId, int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = $this->db->prepare(
            "SELECT u.full_name, u.username AS nisn, MIN(mv.viewed_at) AS viewed_at
             FROM material_views mv
             JOIN users u ON mv.student_id = u.id AND u.is_deleted = 0
             WHERE mv.material_id = ?
             GROUP BY u.id, u.full_name, u.username
             ORDER BY viewed_at DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, $materialId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
