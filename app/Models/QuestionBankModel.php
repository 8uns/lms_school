<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Session;

class QuestionBankModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getTeacherQuestionStatsByAcademicYear(int $academicYearId, ?int $teacherId = null): array
    {
        $teacherId ??= (int) Session::get('user_id', 0);
        if ($teacherId <= 0 || $academicYearId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT
                s.subject_name,
                ay.year_name,
                ay.semester,
                c.class_name,
                c.id AS class_id,
                (SELECT COUNT(*)
                 FROM question_bank qb
                 WHERE qb.subject_id = ta.subject_id
                   AND qb.classroom_id = ta.classroom_id
                   AND qb.academic_year_id = ta.academic_year_id
                   AND qb.teacher_id = ta.teacher_id
                   AND qb.is_deleted = 0
                ) AS total_soal,
                ta.subject_id,
                ta.classroom_id,
                ta.academic_year_id
             FROM teacher_assignments ta
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE ta.teacher_id = ?
               AND ay.id = ?
             ORDER BY s.subject_name ASC, c.class_name ASC'
        );
        $stmt->execute([$teacherId, $academicYearId]);
        return $stmt->fetchAll();
    }

    public function getTeacherQuestionStats(?int $teacherId = null): array
    {
        $teacherId ??= (int) Session::get('user_id', 0);
        if ($teacherId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT
                s.subject_name,
                ay.year_name,
                ay.semester,
                c.class_name,
                c.id AS class_id,
                (SELECT COUNT(*)
                 FROM question_bank qb
                 WHERE qb.subject_id = ta.subject_id
                   AND qb.classroom_id = ta.classroom_id
                   AND qb.academic_year_id = ta.academic_year_id
                   AND qb.teacher_id = ta.teacher_id
                   AND qb.is_deleted = 0
                ) AS total_soal,
                ta.subject_id,
                ta.classroom_id,
                ta.academic_year_id
             FROM teacher_assignments ta
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE ta.teacher_id = ?
               AND ay.is_active = 1
             ORDER BY s.subject_name ASC, c.class_name ASC'
        );
        $stmt->execute([$teacherId]);
        return $stmt->fetchAll();
    }

    public function getQuestionsBySubjectClassAcademicYear(
        int $subjectId,
        int $classroomId,
        int $academicYearId,
        ?int $teacherId = null
    ): array {
        $teacherId ??= (int) Session::get('user_id', 0);
        if ($teacherId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT qb.id, qb.question_text, qb.question_type,
                    qo.option_a, qo.option_b, qo.option_c, qo.option_d, qo.option_e,
                    qo.correct_answer,
                    s.subject_name, c.class_name, ay.year_name, ay.semester
             FROM question_bank qb
             LEFT JOIN question_options qo ON qo.question_id = qb.id
             JOIN subjects s ON s.id = qb.subject_id AND s.is_deleted = 0
             JOIN classrooms c ON c.id = qb.classroom_id AND c.is_deleted = 0
             JOIN academic_years ay ON ay.id = qb.academic_year_id AND ay.is_deleted = 0
             WHERE qb.subject_id = ?
               AND qb.classroom_id = ?
               AND qb.academic_year_id = ?
               AND qb.teacher_id = ?
               AND qb.is_deleted = 0
             ORDER BY qb.id ASC'
        );
        $stmt->execute([$subjectId, $classroomId, $academicYearId, $teacherId]);
        return $stmt->fetchAll();
    }

    public function createQuestion(array $data): bool
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                'INSERT INTO question_bank (subject_id, teacher_id, classroom_id, question_text, question_type, academic_year_id, is_deleted)
                 VALUES (?, ?, ?, ?, ?, ?, 0)'
            );
            $stmt->execute([
                (int) $data['subject_id'],
                (int) $data['teacher_id'],
                (int) $data['classroom_id'],
                (string) $data['question_text'],
                (string) $data['question_type'],
                (int) $data['academic_year_id'],
            ]);

            $questionId = (int) $this->db->lastInsertId();

            if ($data['question_type'] === 'Pilihan Ganda') {
                $optStmt = $this->db->prepare(
                    'INSERT INTO question_options (question_id, option_a, option_b, option_c, option_d, option_e, correct_answer)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $optStmt->execute([
                    $questionId,
                    $data['option_a'],
                    $data['option_b'],
                    $data['option_c'],
                    $data['option_d'],
                    $data['option_e'] !== '' ? $data['option_e'] : null,
                    $data['correct_answer'],
                ]);
            }

            $this->db->commit();
            return true;
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('QuestionBankModel::createQuestion gagal: ' . $e->getCode());
            return false;
        }
    }
}
