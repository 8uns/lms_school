<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AccessLogModel;
use App\Models\AssessmentItemModel;
use App\Models\AssessmentsModel;
use App\Models\AssessmentSubmissionModel;
use App\Models\QuestionBankModel;
use App\Models\StudentAnswerModel;

class AssessmentService
{
    private const ALLOWED_TYPES = ['Awal', 'Formatif', 'Sumatif'];
    private const ALLOWED_CATEGORIES = ['Pilihan Ganda', 'Esai', 'Portofolio', 'Proyek'];

    private AssessmentsModel $assessmentsModel;
    private AssessmentItemModel $itemModel;
    private AssessmentSubmissionModel $submissionModel;
    private StudentAnswerModel $answerModel;
    private QuestionBankModel $questionBankModel;
    private AccessLogModel $accessLogModel;

    public function __construct()
    {
        $this->assessmentsModel = new AssessmentsModel();
        $this->itemModel = new AssessmentItemModel();
        $this->submissionModel = new AssessmentSubmissionModel();
        $this->answerModel = new StudentAnswerModel();
        $this->questionBankModel = new QuestionBankModel();
        $this->accessLogModel = new AccessLogModel();
    }

    private function normalizeDateTime(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        $normalized = str_replace('T', ' ', $raw);
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $normalized)) {
            $normalized .= ':00';
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $normalized);
        if ($dt === false || $dt->format('Y-m-d H:i:s') !== $normalized) {
            return null;
        }
        return $normalized;
    }

    public function createAssessment(int $teacherId, array $input): array
    {
        $assignmentId = (int) ($input['teacher_assignment_id'] ?? 0);
        $title = trim((string) ($input['title'] ?? ''));
        $type = trim((string) ($input['assessment_type'] ?? ''));
        $category = trim((string) ($input['category'] ?? ''));
        $startTime = $this->normalizeDateTime((string) ($input['start_time'] ?? ''));
        $duration = (int) ($input['duration_minutes'] ?? 0);

        if ($assignmentId <= 0 || !$this->assessmentsModel->teacherOwnsAssignmentId($teacherId, $assignmentId)) {
            return ['success' => false, 'message' => 'Penugasan kelas/mapel tidak valid atau bukan milik Anda.', 'id' => 0];
        }
        if ($title === '' || mb_strlen($title) > 255) {
            return ['success' => false, 'message' => 'Judul asesmen wajib diisi (maksimal 255 karakter).', 'id' => 0];
        }
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            return ['success' => false, 'message' => 'Tipe asesmen harus Awal, Formatif, atau Sumatif.', 'id' => 0];
        }
        if (!in_array($category, self::ALLOWED_CATEGORIES, true)) {
            return ['success' => false, 'message' => 'Kategori asesmen tidak valid.', 'id' => 0];
        }
        if ($startTime === null) {
            return ['success' => false, 'message' => 'Waktu mulai asesmen wajib diisi dengan format tanggal & jam yang valid.', 'id' => 0];
        }
        if ($duration <= 0 || $duration > 1440) {
            return ['success' => false, 'message' => 'Durasi pengerjaan wajib lebih dari 0 menit (maksimal 1440 menit).', 'id' => 0];
        }

        $newId = $this->assessmentsModel->create([
            'teacher_assignment_id' => $assignmentId,
            'title' => $title,
            'assessment_type' => $type,
            'category' => $category,
            'start_time' => $startTime,
            'duration_minutes' => $duration,
        ]);

        if ($newId > 0) {
            $this->accessLogModel->record($teacherId, "Membuat draft asesmen #{$newId}: {$title}");
            return ['success' => true, 'message' => 'Asesmen berhasil dibuat (Draft). Tambahkan butir soal sebelum mempublikasikan.', 'id' => $newId];
        }

        return ['success' => false, 'message' => 'Gagal menyimpan asesmen.', 'id' => 0];
    }

    public function updateAssessment(int $teacherId, int $assessmentId, array $input): array
    {
        $existing = $this->assessmentsModel->getByIdForTeacher($assessmentId, $teacherId);
        if (!$existing) {
            return ['success' => false, 'message' => 'Asesmen tidak ditemukan atau bukan milik Anda.'];
        }
        if ($existing['status'] !== 'Draft') {
            return ['success' => false, 'message' => 'Asesmen yang sudah Publish tidak dapat diubah.'];
        }

        $title = trim((string) ($input['title'] ?? ''));
        $type = trim((string) ($input['assessment_type'] ?? ''));
        $startTime = $this->normalizeDateTime((string) ($input['start_time'] ?? ''));
        $duration = (int) ($input['duration_minutes'] ?? 0);

        if ($title === '' || mb_strlen($title) > 255) {
            return ['success' => false, 'message' => 'Judul asesmen wajib diisi.'];
        }
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            return ['success' => false, 'message' => 'Tipe asesmen tidak valid.'];
        }
        if ($startTime === null) {
            return ['success' => false, 'message' => 'Waktu mulai wajib diisi.'];
        }
        if ($duration <= 0 || $duration > 1440) {
            return ['success' => false, 'message' => 'Durasi wajib lebih dari 0 menit.'];
        }

        if ($this->assessmentsModel->update($assessmentId, $teacherId, [
            'title' => $title,
            'assessment_type' => $type,
            'start_time' => $startTime,
            'duration_minutes' => $duration,
        ])) {
            $this->accessLogModel->record($teacherId, "Mengubah draft asesmen #{$assessmentId}");
            return ['success' => true, 'message' => 'Data asesmen berhasil diperbarui.'];
        }

        return ['success' => false, 'message' => 'Gagal memperbarui asesmen.'];
    }

    public function addQuestionToAssessment(int $teacherId, int $assessmentId, int $questionId, float $points): array
    {
        $assessment = $this->assessmentsModel->getByIdForTeacher($assessmentId, $teacherId);
        if (!$assessment) {
            return ['success' => false, 'message' => 'Asesmen tidak ditemukan atau bukan milik Anda.'];
        }
        if ($assessment['status'] !== 'Draft') {
            return ['success' => false, 'message' => 'Soal tidak dapat ditambahkan ke asesmen yang sudah Publish.'];
        }
        if ($points <= 0 || $points > 999.99) {
            return ['success' => false, 'message' => 'Bobot poin soal harus lebih dari 0.'];
        }

        $question = $this->questionBankModel->getByIdForTeacher($questionId, $teacherId);
        if (!$question) {
            return ['success' => false, 'message' => 'Soal tidak ditemukan di bank soal Anda.'];
        }

        // Validasi §13: satu asesmen hanya berisi satu jenis soal sesuai assessments.category
        if ($question['question_type'] !== $assessment['category']) {
            return [
                'success' => false,
                'message' => "Tipe soal ({$question['question_type']}) tidak sesuai dengan kategori asesmen ({$assessment['category']}).",
            ];
        }

        if ((int) $question['subject_id'] !== (int) $assessment['subject_id']) {
            return ['success' => false, 'message' => 'Soal berasal dari mata pelajaran berbeda.'];
        }

        // Validasi §13: cegah soal ganda dalam satu asesmen
        if ($this->itemModel->existsInAssessment($assessmentId, $questionId)) {
            return ['success' => false, 'message' => 'Soal tersebut sudah ada di dalam asesmen ini.'];
        }

        if ($this->itemModel->addItem($assessmentId, $questionId, $points)) {
            return ['success' => true, 'message' => 'Soal berhasil ditambahkan ke asesmen.'];
        }

        return ['success' => false, 'message' => 'Gagal menambahkan soal ke asesmen.'];
    }

    public function updateItemPoints(int $teacherId, int $assessmentId, int $itemId, float $points): array
    {
        $assessment = $this->assessmentsModel->getByIdForTeacher($assessmentId, $teacherId);
        if (!$assessment || $assessment['status'] !== 'Draft') {
            return ['success' => false, 'message' => 'Poin hanya dapat diubah saat asesmen berstatus Draft.'];
        }
        if ($points <= 0 || $points > 999.99) {
            return ['success' => false, 'message' => 'Bobot poin harus lebih dari 0.'];
        }

        if ($this->itemModel->updatePoints($itemId, $assessmentId, $points)) {
            return ['success' => true, 'message' => 'Bobot poin soal berhasil diperbarui.'];
        }
        return ['success' => false, 'message' => 'Gagal memperbarui poin soal.'];
    }

    public function removeItemFromAssessment(int $teacherId, int $assessmentId, int $itemId): array
    {
        $assessment = $this->assessmentsModel->getByIdForTeacher($assessmentId, $teacherId);
        if (!$assessment || $assessment['status'] !== 'Draft') {
            return ['success' => false, 'message' => 'Soal hanya dapat dihapus dari asesmen berstatus Draft.'];
        }

        if ($this->itemModel->removeItem($itemId, $assessmentId)) {
            return ['success' => true, 'message' => 'Soal berhasil dihapus dari asesmen.'];
        }
        return ['success' => false, 'message' => 'Gagal menghapus soal dari asesmen.'];
    }

    public function publishAssessment(int $teacherId, int $assessmentId): array
    {
        $assessment = $this->assessmentsModel->getByIdForTeacher($assessmentId, $teacherId);
        if (!$assessment) {
            return ['success' => false, 'message' => 'Asesmen tidak ditemukan atau bukan milik Anda.'];
        }
        if ($assessment['status'] !== 'Draft') {
            return ['success' => false, 'message' => 'Asesmen sudah berstatus Publish.'];
        }

        // Validasi wajib §8 sebelum publish
        if (empty($assessment['start_time']) || (int) ($assessment['duration_minutes'] ?? 0) <= 0) {
            return ['success' => false, 'message' => 'Waktu mulai dan durasi (> 0 menit) wajib diisi sebelum Publish.'];
        }
        if ($this->itemModel->countByAssessment($assessmentId) < 1) {
            return ['success' => false, 'message' => 'Tambahkan minimal 1 butir soal sebelum mempublikasikan asesmen.'];
        }

        if ($this->assessmentsModel->publish($assessmentId, $teacherId)) {
            $this->accessLogModel->record($teacherId, "Publish asesmen #{$assessmentId}: {$assessment['title']}");
            return ['success' => true, 'message' => 'Asesmen berhasil dipublikasikan dan kini terjadwal untuk siswa.'];
        }

        return ['success' => false, 'message' => 'Gagal mempublikasikan asesmen.'];
    }

    public function deleteDraftAssessment(int $teacherId, int $assessmentId): array
    {
        if ($this->assessmentsModel->deleteDraft($assessmentId, $teacherId)) {
            $this->accessLogModel->record($teacherId, "Menghapus draft asesmen #{$assessmentId}");
            return ['success' => true, 'message' => 'Draft asesmen berhasil dihapus.'];
        }
        return ['success' => false, 'message' => 'Hanya asesmen berstatus Draft tanpa peserta yang dapat dihapus.'];
    }

    /**
     * Menutup secara idempoten seluruh submission siswa offline yang sudah melewati batas waktu + toleransi.
     */
    public function closeExpiredSubmissionsForTeacher(int $teacherId, int $assessmentId = 0): void
    {
        $expiredList = $this->submissionModel->getExpiredOpenSubmissionsForTeacher($teacherId, $assessmentId);
        foreach ($expiredList as $row) {
            $subId = (int) $row['submission_id'];
            $assId = (int) $row['assessment_id'];
            $endTime = (string) $row['end_time'];

            // Hitung nilai PG HANYA bila baris yang berubah = 1 (idempoten, AGENTS.md §7C)
            if ($this->submissionModel->closeExpiredById($subId, $endTime)) {
                if ($row['category'] === 'Pilihan Ganda') {
                    $score = $this->answerModel->gradeMultipleChoiceSubmission($subId, $assId);
                    $this->submissionModel->updateScore($subId, $score, false);
                }
            }
        }
    }

    /**
     * Menyimpan hasil koreksi manual guru untuk Esai / Portofolio / Proyek.
     */
    public function saveManualGrading(int $teacherId, int $submissionId, array $pointsInput, array $feedbackInput): array
    {
        $submission = $this->submissionModel->getByIdForTeacher($submissionId, $teacherId);
        if (!$submission) {
            return ['success' => false, 'message' => 'Submission tidak ditemukan atau bukan milik kelas Anda.'];
        }
        if ($submission['category'] === 'Pilihan Ganda') {
            return ['success' => false, 'message' => 'Asesmen Pilihan Ganda dinilai otomatis oleh server.'];
        }
        if (!in_array($submission['status'], ['Selesai', 'Sudah Dinilai'], true)) {
            return ['success' => false, 'message' => 'Submission belum selesai dikerjakan oleh siswa.'];
        }

        $gradesByQuestionId = [];
        foreach ($pointsInput as $qid => $pts) {
            $questionId = (int) $qid;
            if ($questionId <= 0) {
                continue;
            }
            $gradesByQuestionId[$questionId] = [
                'points_earned' => is_numeric($pts) ? (float) $pts : 0.0,
                'teacher_feedback' => (string) ($feedbackInput[$qid] ?? ''),
            ];
        }

        try {
            $finalScore = $this->answerModel->saveManualGrades(
                $submissionId,
                (int) $submission['assessment_id'],
                $gradesByQuestionId
            );
            $this->submissionModel->updateScore($submissionId, $finalScore, true);
            $this->accessLogModel->record(
                $teacherId,
                "Menilai manual submission #{$submissionId} (Asesmen #{$submission['assessment_id']}, nilai: {$finalScore})"
            );
            return ['success' => true, 'message' => "Nilai berhasil disimpan (Skor akhir: {$finalScore})."];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'Gagal menyimpan hasil koreksi.'];
        }
    }
}
