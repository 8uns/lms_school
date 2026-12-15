<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\QuestionBankModel;
use App\Models\TeacherassignmentsModel;

class QuestionBankService
{
    private const ALLOWED_TYPES = ['Pilihan Ganda', 'Esai', 'Portofolio', 'Proyek'];
    private const ALLOWED_ANSWERS = ['A', 'B', 'C', 'D', 'E'];

    private QuestionBankModel $questionBankModel;
    private TeacherassignmentsModel $teacherAssignmentsModel;

    public function __construct()
    {
        $this->questionBankModel = new QuestionBankModel();
        $this->teacherAssignmentsModel = new TeacherassignmentsModel();
    }

    public function getTeacherQuestionStats(mixed $academicYearId = null, ?int $teacherId = null): array
    {
        if ($academicYearId !== null && $academicYearId !== '' && (int) $academicYearId > 0) {
            return $this->questionBankModel->getTeacherQuestionStatsByAcademicYear((int) $academicYearId, $teacherId);
        }
        return $this->questionBankModel->getTeacherQuestionStats($teacherId);
    }

    public function teacherOwnsAssignment(int $teacherId, int $subjectId, int $classroomId, int $academicYearId): bool
    {
        return $this->teacherAssignmentsModel->hasAssignment($teacherId, $subjectId, $classroomId, $academicYearId);
    }

    public function getQuestionsBySubjectClassAcademicYear(
        int $subjectId,
        int $classroomId,
        int $academicYearId,
        int $teacherId
    ): array {
        return $this->questionBankModel->getQuestionsBySubjectClassAcademicYear(
            $subjectId,
            $classroomId,
            $academicYearId,
            $teacherId
        );
    }

    public function getStatsForSubjectClass(int $subjectId, int $classroomId, int $academicYearId, int $teacherId): array
    {
        return $this->questionBankModel->getStatsForSubjectClass($subjectId, $classroomId, $academicYearId, $teacherId);
    }

    public function countQuestionsFiltered(
        int $subjectId,
        int $classroomId,
        int $academicYearId,
        int $teacherId,
        string $search = '',
        string $type = ''
    ): int {
        return $this->questionBankModel->countQuestionsFiltered(
            $subjectId,
            $classroomId,
            $academicYearId,
            $teacherId,
            $search,
            $type
        );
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
        return $this->questionBankModel->getQuestionsPaginated(
            $subjectId,
            $classroomId,
            $academicYearId,
            $teacherId,
            $limit,
            $offset,
            $search,
            $type
        );
    }

    /**
     * Validasi bersama untuk isi soal & opsi Pilihan Ganda.
     *
     * @return array{valid: bool, message: string, payload?: array}
     */
    private function validateQuestionContent(array $input): array
    {
        $questionType = trim((string) ($input['question_type'] ?? ''));
        $questionText = trim((string) ($input['question_text'] ?? ''));

        if (!in_array($questionType, self::ALLOWED_TYPES, true)) {
            return ['valid' => false, 'message' => 'Tipe soal tidak valid.'];
        }

        if ($questionText === '') {
            return ['valid' => false, 'message' => 'Teks pertanyaan wajib diisi.'];
        }

        $payload = [
            'question_type' => $questionType,
            'question_text' => $questionText,
        ];

        if ($questionType === 'Pilihan Ganda') {
            $optA = trim((string) ($input['option_a'] ?? ''));
            $optB = trim((string) ($input['option_b'] ?? ''));
            $optC = trim((string) ($input['option_c'] ?? ''));
            $optD = trim((string) ($input['option_d'] ?? ''));
            $optE = trim((string) ($input['option_e'] ?? ''));
            $correct = strtoupper(trim((string) ($input['correct_answer'] ?? '')));

            if ($optA === '' || $optB === '' || $optC === '' || $optD === '') {
                return ['valid' => false, 'message' => 'Opsi jawaban A, B, C, dan D wajib diisi untuk soal Pilihan Ganda.'];
            }
            if (!in_array($correct, self::ALLOWED_ANSWERS, true)) {
                return ['valid' => false, 'message' => 'Kunci jawaban harus berupa huruf A sampai E.'];
            }
            if ($correct === 'E' && $optE === '') {
                return ['valid' => false, 'message' => 'Opsi E harus diisi jika kunci jawaban adalah E.'];
            }

            $payload['option_a'] = $optA;
            $payload['option_b'] = $optB;
            $payload['option_c'] = $optC;
            $payload['option_d'] = $optD;
            $payload['option_e'] = $optE;
            $payload['correct_answer'] = $correct;
        }

        return ['valid' => true, 'message' => '', 'payload' => $payload];
    }

    public function storeQuestion(int $teacherId, array $input): array
    {
        $subjectId = (int) ($input['subject_id'] ?? 0);
        $classroomId = (int) ($input['classroom_id'] ?? 0);
        $academicYearId = (int) ($input['academic_year_id'] ?? 0);

        if ($subjectId <= 0 || $classroomId <= 0 || $academicYearId <= 0) {
            return ['success' => false, 'message' => 'Parameter mapel, kelas, atau tahun ajaran tidak valid.'];
        }

        if (!$this->teacherOwnsAssignment($teacherId, $subjectId, $classroomId, $academicYearId)) {
            return ['success' => false, 'message' => 'Anda tidak memiliki penugasan untuk kelas dan mata pelajaran tersebut.'];
        }

        $validation = $this->validateQuestionContent($input);
        if (!$validation['valid']) {
            return ['success' => false, 'message' => $validation['message']];
        }

        $payload = array_merge($validation['payload'], [
            'subject_id' => $subjectId,
            'teacher_id' => $teacherId,
            'classroom_id' => $classroomId,
            'academic_year_id' => $academicYearId,
        ]);

        if ($this->questionBankModel->createQuestion($payload)) {
            return ['success' => true, 'message' => 'Butir soal berhasil ditambahkan ke bank soal.'];
        }

        return ['success' => false, 'message' => 'Gagal menyimpan butir soal. Silakan coba lagi.'];
    }

    public function updateQuestion(int $teacherId, int $questionId, array $input): array
    {
        $existing = $this->questionBankModel->getByIdForTeacher($questionId, $teacherId);
        if (!$existing) {
            return ['success' => false, 'message' => 'Soal tidak ditemukan atau bukan milik Anda.', 'question' => null];
        }

        if ((int) ($existing['is_locked'] ?? 0) === 1) {
            return [
                'success' => false,
                'message' => 'Soal sudah dipakai di asesmen yang dipublikasikan atau memiliki jawaban siswa sehingga tidak boleh diubah. Gunakan tombol Salin untuk membuat soal baru.',
                'question' => $existing,
            ];
        }

        $validation = $this->validateQuestionContent($input);
        if (!$validation['valid']) {
            return ['success' => false, 'message' => $validation['message'], 'question' => $existing];
        }

        if ($this->questionBankModel->updateQuestion($questionId, $teacherId, $validation['payload'])) {
            return ['success' => true, 'message' => 'Butir soal berhasil diperbarui.', 'question' => $existing];
        }

        return ['success' => false, 'message' => 'Gagal memperbarui butir soal.', 'question' => $existing];
    }

    public function duplicateQuestion(int $teacherId, int $questionId): array
    {
        $existing = $this->questionBankModel->getByIdForTeacher($questionId, $teacherId);
        if (!$existing) {
            return ['success' => false, 'message' => 'Soal tidak ditemukan atau bukan milik Anda.', 'question' => null];
        }

        if ($this->questionBankModel->duplicateQuestion($questionId, $teacherId)) {
            return ['success' => true, 'message' => 'Soal berhasil disalin sebagai butir soal baru.', 'question' => $existing];
        }

        return ['success' => false, 'message' => 'Gagal menyalin soal.', 'question' => $existing];
    }

    public function deleteQuestion(int $teacherId, int $questionId): array
    {
        $existing = $this->questionBankModel->getByIdForTeacher($questionId, $teacherId);
        if (!$existing) {
            return ['success' => false, 'message' => 'Soal tidak ditemukan atau bukan milik Anda.', 'question' => null];
        }

        if ((int) ($existing['is_locked'] ?? 0) === 1) {
            return [
                'success' => false,
                'message' => 'Soal sudah dipakai di asesmen yang dipublikasikan atau memiliki jawaban siswa sehingga tidak dapat dihapus.',
                'question' => $existing,
            ];
        }

        if ($this->questionBankModel->deleteQuestion($questionId, $teacherId)) {
            return ['success' => true, 'message' => 'Butir soal berhasil dihapus.', 'question' => $existing];
        }

        return ['success' => false, 'message' => 'Gagal menghapus butir soal.', 'question' => $existing];
    }
}
