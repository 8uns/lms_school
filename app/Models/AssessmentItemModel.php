<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class AssessmentItemModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Untuk tampilan Guru (termasuk kunci jawaban correct_answer). Satu query JOIN (hindari N+1).
     */
    public function getByAssessment(int $assessmentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ai.id AS item_id, ai.assessment_id, ai.question_id, ai.order_number, ai.points,
                    qb.question_text, qb.question_type,
                    qo.option_a, qo.option_b, qo.option_c, qo.option_d, qo.option_e, qo.correct_answer
             FROM assessment_items ai
             JOIN question_bank qb ON ai.question_id = qb.id
             LEFT JOIN question_options qo ON qo.question_id = qb.id
             WHERE ai.assessment_id = ?
             ORDER BY ai.order_number ASC, ai.id ASC'
        );
        $stmt->execute([$assessmentId]);
        return $stmt->fetchAll();
    }

    /**
     * KHUSUS HALAMAN UJIAN SISWA: TIDAK PERNAH memilih question_options.correct_answer (AGENTS.md §8).
     * Mengambil semua soal + opsi dalam SATU query JOIN.
     */
    public function getQuestionsForStudentExam(int $assessmentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ai.id AS item_id, ai.question_id, ai.order_number, ai.points,
                    qb.question_text, qb.question_type,
                    qo.option_a, qo.option_b, qo.option_c, qo.option_d, qo.option_e
             FROM assessment_items ai
             JOIN question_bank qb ON ai.question_id = qb.id
             LEFT JOIN question_options qo ON qo.question_id = qb.id
             WHERE ai.assessment_id = ?
             ORDER BY ai.order_number ASC, ai.id ASC'
        );
        $stmt->execute([$assessmentId]);
        return $stmt->fetchAll();
    }

    public function existsInAssessment(int $assessmentId, int $questionId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM assessment_items WHERE assessment_id = ? AND question_id = ? LIMIT 1'
        );
        $stmt->execute([$assessmentId, $questionId]);
        return (bool) $stmt->fetchColumn();
    }

    public function countByAssessment(int $assessmentId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM assessment_items WHERE assessment_id = ?');
        $stmt->execute([$assessmentId]);
        return (int) $stmt->fetchColumn();
    }

    public function addItem(int $assessmentId, int $questionId, float $points = 1.00): bool
    {
        if ($points <= 0 || $points > 999.99) {
            return false;
        }
        if ($this->existsInAssessment($assessmentId, $questionId)) {
            return false;
        }

        try {
            $orderStmt = $this->db->prepare(
                'SELECT COALESCE(MAX(order_number), 0) + 1 FROM assessment_items WHERE assessment_id = ?'
            );
            $orderStmt->execute([$assessmentId]);
            $nextOrder = (int) $orderStmt->fetchColumn();

            $stmt = $this->db->prepare(
                'INSERT INTO assessment_items (assessment_id, question_id, order_number, points)
                 VALUES (?, ?, ?, ?)'
            );
            return $stmt->execute([$assessmentId, $questionId, $nextOrder, number_format($points, 2, '.', '')]);
        } catch (\PDOException $e) {
            error_log('AssessmentItemModel::addItem gagal: ' . $e->getCode());
            return false;
        }
    }

    public function updatePoints(int $itemId, int $assessmentId, float $points): bool
    {
        if ($points <= 0 || $points > 999.99) {
            return false;
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE assessment_items SET points = ? WHERE id = ? AND assessment_id = ?'
            );
            $stmt->execute([number_format($points, 2, '.', ''), $itemId, $assessmentId]);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('AssessmentItemModel::updatePoints gagal: ' . $e->getCode());
            return false;
        }
    }

    public function removeItem(int $itemId, int $assessmentId): bool
    {
        try {
            $stmt = $this->db->prepare(
                'DELETE FROM assessment_items WHERE id = ? AND assessment_id = ?'
            );
            $stmt->execute([$itemId, $assessmentId]);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('AssessmentItemModel::removeItem gagal: ' . $e->getCode());
            return false;
        }
    }
}
