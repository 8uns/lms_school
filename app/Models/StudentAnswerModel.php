<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class StudentAnswerModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Endpoint ringan simpan jawaban ujian (high concurrency, AGENTS.md §8).
     * Satu query INSERT ... ON DUPLICATE KEY UPDATE memanfaatkan UNIQUE(submission_id, question_id).
     */
    public function saveAnswer(int $submissionId, int $questionId, string $answerText): bool
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO student_answers (submission_id, question_id, answer_text)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE answer_text = VALUES(answer_text)'
            );
            return $stmt->execute([$submissionId, $questionId, $answerText]);
        } catch (\PDOException $e) {
            error_log('StudentAnswerModel::saveAnswer gagal: ' . $e->getCode());
            return false;
        }
    }

    public function getAnswerMapBySubmission(int $submissionId): array
    {
        $stmt = $this->db->prepare(
            'SELECT question_id, answer_text FROM student_answers WHERE submission_id = ?'
        );
        $stmt->execute([$submissionId]);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['question_id']] = (string) ($row['answer_text'] ?? '');
        }
        return $map;
    }

    /**
     * Mengambil soal, opsi, kunci jawaban, dan jawaban siswa dalam SATU query JOIN
     * (dipakai untuk koreksi guru dan review hasil siswa SETELAH kunci boleh dibuka).
     */
    public function getDetailedAnswersForReview(int $submissionId, int $assessmentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ai.id AS item_id, ai.question_id, ai.order_number, ai.points,
                    qb.question_text, qb.question_type,
                    qo.option_a, qo.option_b, qo.option_c, qo.option_d, qo.option_e, qo.correct_answer,
                    sa.id AS answer_id, sa.answer_text, sa.file_attachment, sa.points_earned,
                    sa.teacher_feedback, sa.is_correct
             FROM assessment_items ai
             JOIN question_bank qb ON ai.question_id = qb.id
             LEFT JOIN question_options qo ON qo.question_id = qb.id
             LEFT JOIN student_answers sa ON sa.question_id = ai.question_id AND sa.submission_id = ?
             WHERE ai.assessment_id = ?
             ORDER BY ai.order_number ASC, ai.id ASC'
        );
        $stmt->execute([$submissionId, $assessmentId]);
        return $stmt->fetchAll();
    }

    /**
     * Penilaian otomatis Pilihan Ganda di server sesuai rumus AGENTS.md §8:
     * PG benar -> points_earned = assessment_items.points; salah -> 0.
     * total_score = ROUND(SUM(points_earned) / SUM(points) * 100, 2).
     */
    public function gradeMultipleChoiceSubmission(int $submissionId, int $assessmentId): float
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT ai.question_id, ai.points, qo.correct_answer, sa.id AS answer_id, sa.answer_text
                 FROM assessment_items ai
                 LEFT JOIN question_options qo ON qo.question_id = ai.question_id
                 LEFT JOIN student_answers sa ON sa.question_id = ai.question_id AND sa.submission_id = ?
                 WHERE ai.assessment_id = ?'
            );
            $stmt->execute([$submissionId, $assessmentId]);
            $rows = $stmt->fetchAll();

            $totalPoints = 0.0;
            $earnedPoints = 0.0;

            $updStmt = $this->db->prepare(
                'UPDATE student_answers SET is_correct = ?, points_earned = ? WHERE id = ?'
            );

            foreach ($rows as $row) {
                $maxPts = (float) ($row['points'] ?? 1.0);
                $totalPoints += $maxPts;

                $correctKey = strtoupper(trim((string) ($row['correct_answer'] ?? '')));
                $studentAns = strtoupper(trim((string) ($row['answer_text'] ?? '')));
                $isCorrect = ($correctKey !== '' && $studentAns === $correctKey) ? 1 : 0;
                $pts = $isCorrect === 1 ? $maxPts : 0.0;
                $earnedPoints += $pts;

                if (!empty($row['answer_id'])) {
                    $updStmt->execute([
                        $isCorrect,
                        number_format($pts, 2, '.', ''),
                        (int) $row['answer_id'],
                    ]);
                }
            }

            $finalScore = $totalPoints > 0.0 ? round(($earnedPoints / $totalPoints) * 100, 2) : 0.0;
            $this->db->commit();
            return $finalScore;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('StudentAnswerModel::gradeMultipleChoiceSubmission gagal: ' . $e->getMessage());
            return 0.0;
        }
    }

    /**
     * Menyimpan nilai manual per soal (Esai/Portofolio/Proyek) dan menghitung skala 0-100.
     *
     * @param array<int, array{points_earned: float, teacher_feedback: string}> $gradesByQuestionId
     */
    public function saveManualGrades(int $submissionId, int $assessmentId, array $gradesByQuestionId): float
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT ai.question_id, ai.points FROM assessment_items ai WHERE ai.assessment_id = ?'
            );
            $stmt->execute([$assessmentId]);
            $items = $stmt->fetchAll();

            $upsert = $this->db->prepare(
                'INSERT INTO student_answers (submission_id, question_id, answer_text, points_earned, teacher_feedback, is_correct)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    points_earned = VALUES(points_earned),
                    teacher_feedback = VALUES(teacher_feedback),
                    is_correct = VALUES(is_correct)'
            );

            $totalPoints = 0.0;
            $earnedPoints = 0.0;

            foreach ($items as $item) {
                $qid = (int) $item['question_id'];
                $maxPts = (float) $item['points'];
                $totalPoints += $maxPts;

                $input = $gradesByQuestionId[$qid] ?? ['points_earned' => 0.0, 'teacher_feedback' => ''];
                $pts = max(0.0, min($maxPts, (float) ($input['points_earned'] ?? 0.0)));
                $feedback = trim((string) ($input['teacher_feedback'] ?? ''));
                $isCorrect = $pts > 0.0 ? 1 : 0;
                $earnedPoints += $pts;

                $upsert->execute([
                    $submissionId,
                    $qid,
                    '',
                    number_format($pts, 2, '.', ''),
                    $feedback !== '' ? $feedback : null,
                    $isCorrect,
                ]);
            }

            $finalScore = $totalPoints > 0.0 ? round(($earnedPoints / $totalPoints) * 100, 2) : 0.0;
            $this->db->commit();
            return $finalScore;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('StudentAnswerModel::saveManualGrades gagal: ' . $e->getMessage());
            throw $e;
        }
    }
}
