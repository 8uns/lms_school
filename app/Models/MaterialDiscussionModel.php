<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class MaterialDiscussionModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function countByMaterial(int $materialId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM material_discussions md
             JOIN users u ON md.user_id = u.id AND u.is_deleted = 0
             WHERE md.material_id = ?'
        );
        $stmt->execute([$materialId]);
        return (int) $stmt->fetchColumn();
    }

    public function getByMaterialPaginated(int $materialId, int $limit = 15, int $offset = 0): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $stmt = $this->db->prepare(
            'SELECT md.id, md.material_id, md.user_id, md.comment, md.created_at,
                    u.full_name, u.role
             FROM material_discussions md
             JOIN users u ON md.user_id = u.id AND u.is_deleted = 0
             WHERE md.material_id = ?
             ORDER BY md.created_at DESC, md.id DESC
             LIMIT ? OFFSET ?'
        );
        $stmt->bindValue(1, $materialId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create(int $materialId, int $userId, string $comment): bool
    {
        $clean = trim($comment);
        if ($materialId <= 0 || $userId <= 0 || $clean === '' || mb_strlen($clean, 'UTF-8') > 2000) {
            return false;
        }
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO material_discussions (material_id, user_id, comment) VALUES (?, ?, ?)'
            );
            return $stmt->execute([$materialId, $userId, $clean]);
        } catch (\PDOException $e) {
            error_log('MaterialDiscussionModel::create gagal: ' . $e->getCode());
            return false;
        }
    }

    public function deleteForTeacher(int $commentId, int $teacherId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE md FROM material_discussions md
             JOIN teaching_materials tm ON md.material_id = tm.id
             JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
             WHERE md.id = ? AND ta.teacher_id = ?'
        );
        $stmt->execute([$commentId, $teacherId]);
        return $stmt->rowCount() > 0;
    }

    public function deleteOwnComment(int $commentId, int $userId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM material_discussions WHERE id = ? AND user_id = ?');
        $stmt->execute([$commentId, $userId]);
        return $stmt->rowCount() > 0;
    }

    public function countRecentForTeacher(int $teacherId, int $academicYearId = 0): int
    {
        $sql = 'SELECT COUNT(*)
                FROM material_discussions md
                JOIN teaching_materials tm ON md.material_id = tm.id
                JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN users u ON md.user_id = u.id AND u.is_deleted = 0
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

    public function getRecentForTeacherPaginated(int $teacherId, int $limit = 15, int $offset = 0, int $academicYearId = 0): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $sql = 'SELECT md.id, md.material_id, md.user_id, md.comment, md.created_at,
                       u.full_name, u.role, tm.title AS material_title,
                       s.subject_name, c.class_name
                FROM material_discussions md
                JOIN teaching_materials tm ON md.material_id = tm.id
                JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                JOIN users u ON md.user_id = u.id AND u.is_deleted = 0
                WHERE ta.teacher_id = ?';
        $intParams = [$teacherId];
        if ($academicYearId > 0) {
            $sql .= ' AND ay.id = ?';
            $intParams[] = $academicYearId;
        } else {
            $sql .= ' AND ay.is_active = 1';
        }
        $sql .= ' ORDER BY md.created_at DESC, md.id DESC LIMIT ? OFFSET ?';
        $stmt = $this->db->prepare($sql);
        $idx = 1;
        foreach ($intParams as $v) {
            $stmt->bindValue($idx++, $v, \PDO::PARAM_INT);
        }
        $stmt->bindValue($idx++, $limit, \PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countRecentForStudent(int $studentId, int $academicYearId): int
    {
        if ($studentId <= 0 || $academicYearId <= 0) {
            return 0;
        }
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM material_discussions md
             JOIN teaching_materials tm ON md.material_id = tm.id AND tm.status = 'Publish'
             JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
             JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
             JOIN users u ON md.user_id = u.id AND u.is_deleted = 0
             WHERE sc.student_id = ? AND sc.academic_year_id = ?"
        );
        $stmt->execute([$studentId, $academicYearId]);
        return (int) $stmt->fetchColumn();
    }

    public function getRecentForStudentPaginated(int $studentId, int $academicYearId, int $limit = 15, int $offset = 0): array
    {
        if ($studentId <= 0 || $academicYearId <= 0) {
            return [];
        }
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $stmt = $this->db->prepare(
            "SELECT md.id, md.material_id, md.user_id, md.comment, md.created_at,
                    u.full_name, u.role, tm.title AS material_title,
                    s.subject_name, c.class_name
             FROM material_discussions md
             JOIN teaching_materials tm ON md.material_id = tm.id AND tm.status = 'Publish'
             JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
             JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN users u ON md.user_id = u.id AND u.is_deleted = 0
             WHERE sc.student_id = ? AND sc.academic_year_id = ?
             ORDER BY md.created_at DESC, md.id DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->bindValue(1, $studentId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $academicYearId, \PDO::PARAM_INT);
        $stmt->bindValue(3, $limit, \PDO::PARAM_INT);
        $stmt->bindValue(4, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
