<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AssessmentItemModel;
use App\Models\AssessmentsModel;
use App\Models\AssessmentSubmissionModel;
use App\Models\StudentAnswerModel;

class ExamService
{
    private const ALLOWED_PG_OPTIONS = ['A', 'B', 'C', 'D', 'E'];

    private AssessmentsModel $assessmentsModel;
    private AssessmentItemModel $itemModel;
    private AssessmentSubmissionModel $submissionModel;
    private StudentAnswerModel $answerModel;

    public function __construct()
    {
        $this->assessmentsModel = new AssessmentsModel();
        $this->itemModel = new AssessmentItemModel();
        $this->submissionModel = new AssessmentSubmissionModel();
        $this->answerModel = new StudentAnswerModel();
    }

    /**
     * Menutup submission siswa secara idempoten apabila sudah melewati waktu selesai + toleransi 5 menit.
     */
    public function closeIfExpired(array $assessment, array $submission): array
    {
        if (
            ($submission['status'] ?? '') === 'Sedang Mengerjakan'
            && !empty($assessment['is_after_tolerance'])
        ) {
            $subId = (int) $submission['id'];
            $assId = (int) $assessment['id'];
            $endTime = (string) $assessment['end_time'];

            if ($this->submissionModel->closeExpiredById($subId, $endTime)) {
                if (($assessment['category'] ?? '') === 'Pilihan Ganda') {
                    $score = $this->answerModel->gradeMultipleChoiceSubmission($subId, $assId);
                    $this->submissionModel->updateScore($subId, $score, false);
                }
            }

            $fresh = $this->submissionModel->getByAssessmentAndStudent($assId, (int) $submission['student_id']);
            return is_array($fresh) ? $fresh : $submission;
        }

        return $submission;
    }

    /**
     * Daftar asesmen Publish yang tersedia bagi siswa sekaligus menutup otomatis submission kedaluwarsa.
     */
    public function getAvailableAssessmentsForStudent(int $studentId, int $academicYearId): array
    {
        if ($studentId <= 0 || $academicYearId <= 0) {
            return [];
        }

        $rows = $this->assessmentsModel->getAvailableForStudent($studentId, $academicYearId);
        foreach ($rows as &$row) {
            if (
                !empty($row['submission_id'])
                && $row['submission_status'] === 'Sedang Mengerjakan'
                && !empty($row['is_after_tolerance'])
            ) {
                $subId = (int) $row['submission_id'];
                $assId = (int) $row['id'];
                if ($this->submissionModel->closeExpiredById($subId, (string) $row['end_time'])) {
                    if ($row['category'] === 'Pilihan Ganda') {
                        $score = $this->answerModel->gradeMultipleChoiceSubmission($subId, $assId);
                        $this->submissionModel->updateScore($subId, $score, false);
                        $row['total_score'] = number_format($score, 2, '.', '');
                    }
                }
                $row['submission_status'] = 'Selesai';
            }
        }
        unset($row);

        return $rows;
    }

    /**
     * Memulai atau melanjutkan ujian siswa dengan aturan waktu server yang ketat (§7C & §8).
     *
     * @return array{ok: bool, error?: string, assessment?: array, submission?: array, questions?: array, answers?: array}
     */
    public function openExamForStudent(int $assessmentId, int $studentId): array
    {
        $assessment = $this->assessmentsModel->getForStudentById($assessmentId, $studentId);
        if (!$assessment) {
            return ['ok' => false, 'error' => 'Asesmen tidak ditemukan atau tidak tersedia untuk kelas Anda.'];
        }

        $submission = $this->submissionModel->getByAssessmentAndStudent($assessmentId, $studentId);
        if (is_array($submission)) {
            $submission = $this->closeIfExpired($assessment, $submission);
            if (in_array($submission['status'], ['Selesai', 'Sudah Dinilai'], true)) {
                return ['ok' => false, 'error' => 'Anda sudah menyelesaikan asesmen ini.'];
            }
        } else {
            // Hanya boleh memulai jika NOW() di antara start_time dan waktu selesai asesmen
            if (empty($assessment['is_open'])) {
                return ['ok' => false, 'error' => 'Asesmen belum dimulai atau waktu pengerjaan sudah berakhir.'];
            }
            $submissionId = $this->submissionModel->ensureSubmission($assessmentId, $studentId);
            $this->submissionModel->markStartedOnce($submissionId, $studentId);
            $submission = $this->submissionModel->getByAssessmentAndStudent($assessmentId, $studentId);
        }

        if (!is_array($submission)) {
            return ['ok' => false, 'error' => 'Gagal menyiapkan lembar pengerjaan ujian.'];
        }

        if ($submission['started_at'] === null) {
            if (empty($assessment['is_open'])) {
                return ['ok' => false, 'error' => 'Waktu pengerjaan asesmen belum dimulai atau sudah berakhir.'];
            }
            $this->submissionModel->markStartedOnce((int) $submission['id'], $studentId);
            $submission = $this->submissionModel->getByAssessmentAndStudent($assessmentId, $studentId);
        }

        if (empty($assessment['is_within_tolerance'])) {
            $this->closeIfExpired($assessment, $submission);
            return ['ok' => false, 'error' => 'Waktu pengerjaan asesmen telah berakhir.'];
        }

        // Ambil semua soal & opsi TANPA correct_answer dalam satu query JOIN
        $questions = $this->itemModel->getQuestionsForStudentExam($assessmentId);
        $answers = $this->answerModel->getAnswerMapBySubmission((int) $submission['id']);

        return [
            'ok' => true,
            'assessment' => $assessment,
            'submission' => $submission,
            'questions' => $questions,
            'answers' => $answers,
        ];
    }

    /**
     * Endpoint ringan simpan 1 jawaban siswa (dipanggil via fetch/Alpine saat mengerjakan).
     */
    public function saveStudentAnswer(int $assessmentId, int $studentId, int $questionId, string $answerText): array
    {
        if ($assessmentId <= 0 || $studentId <= 0 || $questionId <= 0) {
            return ['ok' => false, 'status' => 400, 'message' => 'Parameter jawaban tidak valid.'];
        }

        $assessment = $this->assessmentsModel->getForStudentById($assessmentId, $studentId);
        if (!$assessment) {
            return ['ok' => false, 'status' => 403, 'message' => 'Akses asesmen ditolak.'];
        }

        $submission = $this->submissionModel->getByAssessmentAndStudent($assessmentId, $studentId);
        if (!is_array($submission) || $submission['status'] !== 'Sedang Mengerjakan') {
            return ['ok' => false, 'status' => 403, 'message' => 'Ujian sudah selesai atau belum dimulai.'];
        }

        // Tolak jawaban setelah waktu selesai + toleransi 5 menit (server time)
        if (empty($assessment['is_within_tolerance'])) {
            $this->closeIfExpired($assessment, $submission);
            return ['ok' => false, 'status' => 403, 'message' => 'Waktu ujian dan masa toleransi sudah habis.'];
        }

        if (!$this->itemModel->existsInAssessment($assessmentId, $questionId)) {
            return ['ok' => false, 'status' => 400, 'message' => 'Soal tidak termasuk dalam asesmen ini.'];
        }

        $cleanAnswer = trim($answerText);
        if ($assessment['category'] === 'Pilihan Ganda') {
            $cleanAnswer = strtoupper($cleanAnswer);
            if (!in_array($cleanAnswer, self::ALLOWED_PG_OPTIONS, true)) {
                return ['ok' => false, 'status' => 400, 'message' => 'Jawaban Pilihan Ganda harus berupa huruf A sampai E.'];
            }
        }

        if ($this->answerModel->saveAnswer((int) $submission['id'], $questionId, $cleanAnswer)) {
            return ['ok' => true, 'status' => 200, 'message' => 'Jawaban tersimpan.'];
        }

        return ['ok' => false, 'status' => 500, 'message' => 'Gagal menyimpan jawaban.'];
    }

    /**
     * Kumpulkan ujian secara idempoten + hitung nilai PG di server bila berubah = 1 baris.
     */
    public function submitExam(int $assessmentId, int $studentId): array
    {
        $assessment = $this->assessmentsModel->getForStudentById($assessmentId, $studentId);
        if (!$assessment) {
            return ['ok' => false, 'message' => 'Asesmen tidak ditemukan atau bukan untuk kelas Anda.'];
        }

        $submission = $this->submissionModel->getByAssessmentAndStudent($assessmentId, $studentId);
        if (!is_array($submission)) {
            return ['ok' => false, 'message' => 'Anda belum memulai asesmen ini.'];
        }

        if (in_array($submission['status'], ['Selesai', 'Sudah Dinilai'], true)) {
            return ['ok' => true, 'message' => 'Ujian sudah dikumpulkan sebelumnya.'];
        }

        $subId = (int) $submission['id'];
        // Jika melewati toleransi, tutup dengan timestamp waktu selesai asesmen; jika dalam masa pengerjaan/toleransi, gunakan NOW()
        $changed = !empty($assessment['is_within_tolerance'])
            ? $this->submissionModel->submitByStudent($subId, $studentId)
            : $this->submissionModel->closeExpiredById($subId, (string) $assessment['end_time']);

        if ($changed && $assessment['category'] === 'Pilihan Ganda') {
            $score = $this->answerModel->gradeMultipleChoiceSubmission($subId, $assessmentId);
            $this->submissionModel->updateScore($subId, $score, false);
        }

        return ['ok' => true, 'message' => 'Jawaban ujian berhasil dikumpulkan.'];
    }

    /**
     * Memeriksa apakah hasil & kunci jawaban sudah boleh ditampilkan ke siswa (§7C).
     */
    public static function canStudentViewResult(array $submissionRow): bool
    {
        $category = (string) ($submissionRow['category'] ?? '');
        $status = (string) ($submissionRow['status'] ?? '');

        if ($category === 'Pilihan Ganda') {
            return in_array($status, ['Selesai', 'Sudah Dinilai'], true)
                && !empty($submissionRow['is_after_tolerance']);
        }

        return $status === 'Sudah Dinilai';
    }

    public function getStudentHistoryWithVisibility(int $studentId): array
    {
        $rows = $this->submissionModel->getStudentHistory($studentId);
        foreach ($rows as &$row) {
            if ($row['status'] === 'Sedang Mengerjakan' && !empty($row['is_after_tolerance'])) {
                $subId = (int) $row['submission_id'];
                $assId = (int) $row['assessment_id'];
                if ($this->submissionModel->closeExpiredById($subId, (string) $row['end_time'])) {
                    if ($row['category'] === 'Pilihan Ganda') {
                        $score = $this->answerModel->gradeMultipleChoiceSubmission($subId, $assId);
                        $this->submissionModel->updateScore($subId, $score, false);
                        $row['total_score'] = number_format($score, 2, '.', '');
                    }
                }
                $row['status'] = 'Selesai';
            }
            $row['can_view_result'] = self::canStudentViewResult($row);
        }
        unset($row);

        return $rows;
    }

    public function getStudentResultDetail(int $submissionId, int $studentId): array
    {
        $submission = $this->submissionModel->getByIdForStudent($submissionId, $studentId);
        if (!$submission) {
            return ['ok' => false, 'error' => 'Data hasil ujian tidak ditemukan.'];
        }

        if ($submission['status'] === 'Sedang Mengerjakan' && !empty($submission['is_after_tolerance'])) {
            $assId = (int) $submission['assessment_id'];
            if ($this->submissionModel->closeExpiredById($submissionId, (string) $submission['end_time'])) {
                if ($submission['category'] === 'Pilihan Ganda') {
                    $score = $this->answerModel->gradeMultipleChoiceSubmission($submissionId, $assId);
                    $this->submissionModel->updateScore($submissionId, $score, false);
                }
            }
            $submission = $this->submissionModel->getByIdForStudent($submissionId, $studentId);
        }

        if (!self::canStudentViewResult($submission)) {
            $msg = $submission['category'] === 'Pilihan Ganda'
                ? 'Hasil dan kunci jawaban baru dapat dilihat setelah seluruh waktu ujian dan masa toleransi berakhir.'
                : 'Hasil baru dapat dilihat setelah guru selesai melakukan koreksi manual.';
            return ['ok' => false, 'error' => $msg];
        }

        $items = $this->answerModel->getDetailedAnswersForReview($submissionId, (int) $submission['assessment_id']);
        return [
            'ok' => true,
            'submission' => $submission,
            'items' => $items,
        ];
    }
}
