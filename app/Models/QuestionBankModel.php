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

    public function countByTeacher(int $teacherId, int $academicYearId = 0): int
    {
        if ($teacherId <= 0) {
            return 0;
        }
        if ($academicYearId > 0) {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) AS total FROM question_bank WHERE teacher_id = ? AND academic_year_id = ? AND is_deleted = 0'
            );
            $stmt->execute([$teacherId, $academicYearId]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) AS total FROM question_bank WHERE teacher_id = ? AND is_deleted = 0'
            );
            $stmt->execute([$teacherId]);
        }
        $row = $stmt->fetch();
        return (int) ($row['total'] ?? 0);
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
            "SELECT qb.id, qb.question_text, qb.question_type,
                    qo.option_a, qo.option_b, qo.option_c, qo.option_d, qo.option_e,
                    qo.correct_answer,
                    s.subject_name, c.class_name, ay.year_name, ay.semester,
                    (
                        EXISTS(
                            SELECT 1 FROM assessment_items ai
                            JOIN assessments a ON a.id = ai.assessment_id
                            WHERE ai.question_id = qb.id AND a.status = 'Publish'
                        )
                        OR EXISTS(
                            SELECT 1 FROM student_answers sa WHERE sa.question_id = qb.id
                        )
                    ) AS is_locked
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
             ORDER BY qb.id ASC"
        );
        $stmt->execute([$subjectId, $classroomId, $academicYearId, $teacherId]);
        return $stmt->fetchAll();
    }

    /**
     * Ringkasan total soal (PG & Non-PG) serta label mapel/kelas untuk header Bank Soal.
     *
     * @return array{total: int, pg: int, non_pg: int, subject_name: string, class_name: string}
     */
    public function getStatsForSubjectClass(int $subjectId, int $classroomId, int $academicYearId, int $teacherId): array
    {
        $metaStmt = $this->db->prepare(
            'SELECT s.subject_name, c.class_name
             FROM subjects s
             JOIN classrooms c ON c.id = ?
             WHERE s.id = ?
             LIMIT 1'
        );
        $metaStmt->execute([$classroomId, $subjectId]);
        $meta = $metaStmt->fetch() ?: [];

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN question_type = 'Pilihan Ganda' THEN 1 ELSE 0 END) AS pg_cnt
             FROM question_bank
             WHERE subject_id = ? AND classroom_id = ? AND academic_year_id = ? AND teacher_id = ? AND is_deleted = 0"
        );
        $stmt->execute([$subjectId, $classroomId, $academicYearId, $teacherId]);
        $row = $stmt->fetch() ?: [];
        $total = (int) ($row['total'] ?? 0);
        $pg = (int) ($row['pg_cnt'] ?? 0);

        return [
            'total' => $total,
            'pg' => $pg,
            'non_pg' => max(0, $total - $pg),
            'subject_name' => (string) ($meta['subject_name'] ?? ''),
            'class_name' => (string) ($meta['class_name'] ?? ''),
        ];
    }

    public function countQuestionsFiltered(
        int $subjectId,
        int $classroomId,
        int $academicYearId,
        int $teacherId,
        string $search = '',
        string $type = ''
    ): int {
        $sql = 'SELECT COUNT(*)
                FROM question_bank qb
                WHERE qb.subject_id = ? AND qb.classroom_id = ? AND qb.academic_year_id = ?
                  AND qb.teacher_id = ? AND qb.is_deleted = 0';
        $params = [$subjectId, $classroomId, $academicYearId, $teacherId];

        $type = trim($type);
        if (in_array($type, ['Pilihan Ganda', 'Esai', 'Portofolio', 'Proyek'], true)) {
            $sql .= ' AND qb.question_type = ?';
            $params[] = $type;
        }
        $search = trim($search);
        if ($search !== '') {
            $sql .= ' AND qb.question_text LIKE ?';
            $params[] = '%' . $search . '%';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getQuestionsPaginated(
        int $subjectId,
        int $classroomId,
        int $academicYearId,
        int $teacherId,
        int $limit = 12,
        int $offset = 0,
        string $search = '',
        string $type = ''
    ): array {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        $sql = "SELECT qb.id, qb.question_text, qb.question_type,
                       qo.option_a, qo.option_b, qo.option_c, qo.option_d, qo.option_e,
                       qo.correct_answer,
                       s.subject_name, c.class_name, ay.year_name, ay.semester,
                       (
                           EXISTS(
                               SELECT 1 FROM assessment_items ai
                               JOIN assessments a ON a.id = ai.assessment_id
                               WHERE ai.question_id = qb.id AND a.status = 'Publish'
                           )
                           OR EXISTS(
                               SELECT 1 FROM student_answers sa WHERE sa.question_id = qb.id
                           )
                       ) AS is_locked
                FROM question_bank qb
                LEFT JOIN question_options qo ON qo.question_id = qb.id
                JOIN subjects s ON s.id = qb.subject_id AND s.is_deleted = 0
                JOIN classrooms c ON c.id = qb.classroom_id AND c.is_deleted = 0
                JOIN academic_years ay ON ay.id = qb.academic_year_id AND ay.is_deleted = 0
                WHERE qb.subject_id = ?
                  AND qb.classroom_id = ?
                  AND qb.academic_year_id = ?
                  AND qb.teacher_id = ?
                  AND qb.is_deleted = 0";

        $extra = [];
        $type = trim($type);
        if (in_array($type, ['Pilihan Ganda', 'Esai', 'Portofolio', 'Proyek'], true)) {
            $sql .= ' AND qb.question_type = ?';
            $extra[] = $type;
        }
        $search = trim($search);
        if ($search !== '') {
            $sql .= ' AND qb.question_text LIKE ?';
            $extra[] = '%' . $search . '%';
        }

        $sql .= ' ORDER BY qb.id DESC LIMIT ? OFFSET ?';
        $stmt = $this->db->prepare($sql);
        $idx = 1;
        $stmt->bindValue($idx++, $subjectId, \PDO::PARAM_INT);
        $stmt->bindValue($idx++, $classroomId, \PDO::PARAM_INT);
        $stmt->bindValue($idx++, $academicYearId, \PDO::PARAM_INT);
        $stmt->bindValue($idx++, $teacherId, \PDO::PARAM_INT);
        foreach ($extra as $p) {
            $stmt->bindValue($idx++, $p, \PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $limit, \PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getByIdForTeacher(int $questionId, int $teacherId): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT qb.*, qo.option_a, qo.option_b, qo.option_c, qo.option_d, qo.option_e, qo.correct_answer,
                    (
                        EXISTS(
                            SELECT 1 FROM assessment_items ai
                            JOIN assessments a ON a.id = ai.assessment_id
                            WHERE ai.question_id = qb.id AND a.status = 'Publish'
                        )
                        OR EXISTS(
                            SELECT 1 FROM student_answers sa WHERE sa.question_id = qb.id
                        )
                    ) AS is_locked
             FROM question_bank qb
             LEFT JOIN question_options qo ON qo.question_id = qb.id
             WHERE qb.id = ? AND qb.teacher_id = ? AND qb.is_deleted = 0
             LIMIT 1"
        );
        $stmt->execute([$questionId, $teacherId]);
        return $stmt->fetch();
    }

    public function isQuestionLocked(int $questionId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT (
                EXISTS(
                    SELECT 1 FROM assessment_items ai
                    JOIN assessments a ON a.id = ai.assessment_id
                    WHERE ai.question_id = ? AND a.status = 'Publish'
                )
                OR EXISTS(
                    SELECT 1 FROM student_answers sa WHERE sa.question_id = ?
                )
            ) AS locked"
        );
        $stmt->execute([$questionId, $questionId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Mengambil soal bank milik guru yang sesuai kategori & mapel dan belum masuk ke asesmen ini.
     */
    public function getAvailableForAssessment(
        int $teacherId,
        int $subjectId,
        int $classroomId,
        int $academicYearId,
        string $category,
        int $assessmentId
    ): array {
        $stmt = $this->db->prepare(
            'SELECT qb.id, qb.question_text, qb.question_type, qb.classroom_id, qb.academic_year_id,
                    qo.correct_answer, c.class_name, ay.year_name, ay.semester
             FROM question_bank qb
             LEFT JOIN question_options qo ON qo.question_id = qb.id
             LEFT JOIN classrooms c ON c.id = qb.classroom_id
             LEFT JOIN academic_years ay ON ay.id = qb.academic_year_id
             WHERE qb.teacher_id = ?
               AND qb.subject_id = ?
               AND qb.question_type = ?
               AND qb.is_deleted = 0
               AND NOT EXISTS (
                   SELECT 1 FROM assessment_items ai
                   WHERE ai.assessment_id = ? AND ai.question_id = qb.id
               )
             ORDER BY (qb.academic_year_id = ? AND qb.classroom_id = ?) DESC, qb.id DESC
             LIMIT 200'
        );
        $stmt->execute([$teacherId, $subjectId, $category, $assessmentId, $academicYearId, $classroomId]);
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

    public function updateQuestion(int $questionId, int $teacherId, array $data): bool
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                'UPDATE question_bank
                 SET question_text = ?, question_type = ?
                 WHERE id = ? AND teacher_id = ? AND is_deleted = 0'
            );
            $stmt->execute([
                (string) $data['question_text'],
                (string) $data['question_type'],
                $questionId,
                $teacherId,
            ]);

            if ($data['question_type'] === 'Pilihan Ganda') {
                $optStmt = $this->db->prepare(
                    'INSERT INTO question_options (question_id, option_a, option_b, option_c, option_d, option_e, correct_answer)
                     VALUES (?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                        option_a = VALUES(option_a),
                        option_b = VALUES(option_b),
                        option_c = VALUES(option_c),
                        option_d = VALUES(option_d),
                        option_e = VALUES(option_e),
                        correct_answer = VALUES(correct_answer)'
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
            } else {
                $delOpt = $this->db->prepare('DELETE FROM question_options WHERE question_id = ?');
                $delOpt->execute([$questionId]);
            }

            $this->db->commit();
            return true;
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('QuestionBankModel::updateQuestion gagal: ' . $e->getCode());
            return false;
        }
    }

    public function duplicateQuestion(int $questionId, int $teacherId): bool
    {
        $orig = $this->getByIdForTeacher($questionId, $teacherId);
        if (!$orig) {
            return false;
        }

        return $this->createQuestion([
            'subject_id' => (int) $orig['subject_id'],
            'teacher_id' => $teacherId,
            'classroom_id' => (int) $orig['classroom_id'],
            'academic_year_id' => (int) $orig['academic_year_id'],
            'question_type' => (string) $orig['question_type'],
            'question_text' => (string) $orig['question_text'] . ' (Salinan)',
            'option_a' => (string) ($orig['option_a'] ?? ''),
            'option_b' => (string) ($orig['option_b'] ?? ''),
            'option_c' => (string) ($orig['option_c'] ?? ''),
            'option_d' => (string) ($orig['option_d'] ?? ''),
            'option_e' => (string) ($orig['option_e'] ?? ''),
            'correct_answer' => (string) ($orig['correct_answer'] ?? 'A'),
        ]);
    }

    public function deleteQuestion(int $questionId, int $teacherId): bool
    {
        try {
            $stmt = $this->db->prepare(
                'UPDATE question_bank SET is_deleted = 1 WHERE id = ? AND teacher_id = ? AND is_deleted = 0'
            );
            $stmt->execute([$questionId, $teacherId]);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('QuestionBankModel::deleteQuestion gagal: ' . $e->getCode());
            return false;
        }
    }
}
