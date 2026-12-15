<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AccessLogModel;
use App\Models\AssessmentItemModel;
use App\Models\AssessmentsModel;
use App\Models\AssessmentSubmissionModel;
use App\Models\StudentAnswerModel;

class ExamService
{
    public const MAX_VIOLATION_WARNINGS = 2;
    private const ALLOWED_PG_OPTIONS = ['A', 'B', 'C', 'D', 'E'];
    private const ALLOWED_VIOLATION_REASONS = [
        'pindah_tab' => 'Berpindah tab atau membuka tab baru',
        'keluar_fullscreen' => 'Keluar dari mode layar penuh',
        'pindah_aplikasi' => 'Berpindah ke jendela atau aplikasi lain',
        'lainnya' => 'Meninggalkan fokus layar ujian',
    ];

    private AssessmentsModel $assessmentsModel;
    private AssessmentItemModel $itemModel;
    private AssessmentSubmissionModel $submissionModel;
    private StudentAnswerModel $answerModel;
    private AccessLogModel $accessLogModel;

    public function __construct()
    {
        $this->assessmentsModel = new AssessmentsModel();
        $this->itemModel = new AssessmentItemModel();
        $this->submissionModel = new AssessmentSubmissionModel();
        $this->answerModel = new StudentAnswerModel();
        $this->accessLogModel = new AccessLogModel();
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

        // Cek jumlah pelanggaran fokus di server (kebal refresh halaman)
        $violationCount = $this->accessLogModel->countExamViolations($studentId, (int) $submission['id']);
        if ($violationCount > self::MAX_VIOLATION_WARNINGS) {
            $this->submitExam($assessmentId, $studentId);
            return [
                'ok' => false,
                'error' => 'Ujian Anda telah otomatis diakhiri karena melebihi batas ' . self::MAX_VIOLATION_WARNINGS . 'x peringatan meninggalkan layar ujian.',
            ];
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
            'violation_count' => $violationCount,
            'max_warnings' => self::MAX_VIOLATION_WARNINGS,
        ];
    }

    /**
     * Mencatat pelanggaran fokus layar (pindah tab / keluar fullscreen / pindah aplikasi).
     * Pelanggaran 1..2: peringatan. Pelanggaran > 2 (ke-3): ujian langsung diselesaikan otomatis.
     */
    public function recordExamViolation(int $assessmentId, int $studentId, string $reason): array
    {
        if ($assessmentId <= 0 || $studentId <= 0) {
            return ['ok' => false, 'status' => 400, 'message' => 'Parameter tidak valid.'];
        }

        $assessment = $this->assessmentsModel->getForStudentById($assessmentId, $studentId);
        if (!$assessment) {
            return ['ok' => false, 'status' => 403, 'message' => 'Akses asesmen ditolak.'];
        }

        $submission = $this->submissionModel->getByAssessmentAndStudent($assessmentId, $studentId);
        if (!is_array($submission)) {
            return ['ok' => false, 'status' => 403, 'message' => 'Sesi pengerjaan belum dimulai.'];
        }

        if (in_array($submission['status'], ['Selesai', 'Sudah Dinilai'], true)) {
            return [
                'ok' => true,
                'status' => 200,
                'count' => $this->accessLogModel->countExamViolations($studentId, (int) $submission['id']),
                'max_warnings' => self::MAX_VIOLATION_WARNINGS,
                'force_submitted' => true,
                'message' => 'Ujian sudah berstatus selesai.',
            ];
        }

        if (empty($assessment['is_within_tolerance'])) {
            $this->closeIfExpired($assessment, $submission);
            return [
                'ok' => true,
                'status' => 200,
                'count' => $this->accessLogModel->countExamViolations($studentId, (int) $submission['id']),
                'max_warnings' => self::MAX_VIOLATION_WARNINGS,
                'force_submitted' => true,
                'message' => 'Waktu ujian telah berakhir.',
            ];
        }

        $subId = (int) $submission['id'];
        $safeReason = array_key_exists($reason, self::ALLOWED_VIOLATION_REASONS) ? $reason : 'lainnya';
        $reasonLabel = self::ALLOWED_VIOLATION_REASONS[$safeReason];

        $this->accessLogModel->record(
            $studentId,
            "EXAM_VIOLATION:sub={$subId}:ass={$assessmentId}:reason={$safeReason}"
        );

        $count = $this->accessLogModel->countExamViolations($studentId, $subId);
        if ($count > self::MAX_VIOLATION_WARNINGS) {
            $this->submitExam($assessmentId, $studentId);
            $this->accessLogModel->record(
                $studentId,
                "EXAM_FORCE_SUBMIT:sub={$subId}:ass={$assessmentId}:violations={$count}"
            );
            return [
                'ok' => true,
                'status' => 200,
                'count' => $count,
                'max_warnings' => self::MAX_VIOLATION_WARNINGS,
                'force_submitted' => true,
                'reason_label' => $reasonLabel,
                'message' => 'Batas ' . self::MAX_VIOLATION_WARNINGS . 'x peringatan telah terlampaui (' . $reasonLabel . '). Ujian Anda otomatis diakhiri dan dikumpulkan.',
            ];
        }

        return [
            'ok' => true,
            'status' => 200,
            'count' => $count,
            'max_warnings' => self::MAX_VIOLATION_WARNINGS,
            'force_submitted' => false,
            'reason_label' => $reasonLabel,
            'message' => "Peringatan {$count} dari " . self::MAX_VIOLATION_WARNINGS . ": Terdeteksi {$reasonLabel}. Jika melebihi " . self::MAX_VIOLATION_WARNINGS . 'x peringatan, ujian otomatis diakhiri!',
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
