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

    /**
     * Memvalidasi kepemilikan penugasan guru dan menyimpan butir soal baru ke bank soal.
     *
     * @return array{success: bool, message: string}
     */
    public function storeQuestion(int $teacherId, array $input): array
    {
        $subjectId = (int) ($input['subject_id'] ?? 0);
        $classroomId = (int) ($input['classroom_id'] ?? 0);
        $academicYearId = (int) ($input['academic_year_id'] ?? 0);
        $questionType = trim((string) ($input['question_type'] ?? ''));
        $questionText = trim((string) ($input['question_text'] ?? ''));

        if ($subjectId <= 0 || $classroomId <= 0 || $academicYearId <= 0) {
            return ['success' => false, 'message' => 'Parameter mapel, kelas, atau tahun ajaran tidak valid.'];
        }

        if (!$this->teacherOwnsAssignment($teacherId, $subjectId, $classroomId, $academicYearId)) {
            return ['success' => false, 'message' => 'Anda tidak memiliki penugasan untuk kelas dan mata pelajaran tersebut.'];
        }

        if (!in_array($questionType, self::ALLOWED_TYPES, true)) {
            return ['success' => false, 'message' => 'Tipe soal tidak valid.'];
        }

        if ($questionText === '') {
            return ['success' => false, 'message' => 'Teks pertanyaan wajib diisi.'];
        }

        $payload = [
            'subject_id' => $subjectId,
            'teacher_id' => $teacherId,
            'classroom_id' => $classroomId,
            'academic_year_id' => $academicYearId,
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
                return ['success' => false, 'message' => 'Opsi jawaban A, B, C, dan D wajib diisi untuk soal Pilihan Ganda.'];
            }
            if (!in_array($correct, self::ALLOWED_ANSWERS, true)) {
                return ['success' => false, 'message' => 'Kunci jawaban harus berupa huruf A sampai E.'];
            }
            if ($correct === 'E' && $optE === '') {
                return ['success' => false, 'message' => 'Opsi E harus diisi jika kunci jawaban adalah E.'];
            }

            $payload['option_a'] = $optA;
            $payload['option_b'] = $optB;
            $payload['option_c'] = $optC;
            $payload['option_d'] = $optD;
            $payload['option_e'] = $optE;
            $payload['correct_answer'] = $correct;
        }

        if ($this->questionBankModel->createQuestion($payload)) {
            return ['success' => true, 'message' => 'Butir soal berhasil ditambahkan ke bank soal.'];
        }

        return ['success' => false, 'message' => 'Gagal menyimpan butir soal. Silakan coba lagi.'];
    }
}
