<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AcademicyearsModel;
use App\Models\StudentclassesModel;

class StudentclassesService
{
    private AcademicyearsModel $academicYearsModel;
    private StudentclassesModel $studentclassesModel;

    public function __construct()
    {
        $this->academicYearsModel = new AcademicyearsModel();
        $this->studentclassesModel = new StudentclassesModel();
    }

    public function getAcademicyearId(mixed $academicYearId = null): int
    {
        if ($academicYearId === null || $academicYearId === '' || (int) $academicYearId <= 0) {
            return $this->academicYearsModel->getActiveId();
        }
        return (int) $academicYearId;
    }

    public function getStudentCountPerClasss(mixed $academicYearId = null): array
    {
        $resolvedId = $this->getAcademicyearId($academicYearId);
        if ($resolvedId <= 0) {
            return $this->studentclassesModel->getStudentCountPerClasssYearActive();
        }
        return $this->studentclassesModel->getStudentCountPerClasssYearId($resolvedId);
    }

    public function create(array $data): int
    {
        $studentIds = $data['student_id'] ?? [];
        $classroomId = (int) ($data['classroom_id'] ?? 0);
        $academicYearId = (int) ($data['academic_year_id'] ?? 0);

        if (!is_array($studentIds) || empty($studentIds) || $classroomId <= 0 || $academicYearId <= 0) {
            return 0;
        }

        $inserted = 0;
        foreach ($studentIds as $studentId) {
            $sid = (int) $studentId;
            if ($sid <= 0) {
                continue;
            }
            if ($this->studentclassesModel->create([
                'student_id' => $sid,
                'classroom_id' => $classroomId,
                'academic_year_id' => $academicYearId,
            ])) {
                $inserted++;
            }
        }

        return $inserted;
    }
}
