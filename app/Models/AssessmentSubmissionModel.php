<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class AssessmentSubmissionModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Membuat baris submission secara idempoten (dilindungi UNIQUE(assessment_id, student_id)).
     */
    public function ensureSubmission(int $assessmentId, int $studentId): int
    {
        $stmt = $this->db->prepare(
            "INSERT IGNORE INTO assessment_submissions (assessment_id, student_id, status)
             VALUES (?, ?, 'Belum Dikerjakan')"
        );
        $stmt->execute([$assessmentId, $studentId]);

        $fetch = $this->db->prepare(
            'SELECT id FROM assessment_submissions WHERE assessment_id = ? AND student_id = ? LIMIT 1'
        );
        $fetch->execute([$assessmentId, $studentId]);
        return (int) $fetch->fetchColumn();
    }

    /**
     * Mengisi started_at SEKALI saja oleh server (tidak pernah menimpa, AGENTS.md §8).
     */
    public function markStartedOnce(int $submissionId, int $studentId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE assessment_submissions
             SET started_at = NOW(), status = 'Sedang Mengerjakan'
             WHERE id = ? AND student_id = ? AND started_at IS NULL"
        );
        $stmt->execute([$submissionId, $studentId]);
        return $stmt->rowCount() === 1;
    }

    public function getByAssessmentAndStudent(int $assessmentId, int $studentId): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT id, assessment_id, student_id, started_at, total_score, status, submitted_at, graded_at
             FROM assessment_submissions
             WHERE assessment_id = ? AND student_id = ?
             LIMIT 1'
        );
        $stmt->execute([$assessmentId, $studentId]);
        return $stmt->fetch();
    }

    public function getByIdForStudent(int $submissionId, int $studentId): array|false
    {
        $tol = AssessmentsModel::EXAM_TOLERANCE_MINUTES;
        $stmt = $this->db->prepare(
            "SELECT sub.*, a.title, a.assessment_type, a.category, a.start_time, a.duration_minutes,
                    DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE) AS end_time,
                    (NOW() > DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE)) AS is_after_tolerance,
                    s.subject_name, c.class_name
             FROM assessment_submissions sub
             JOIN assessments a ON sub.assessment_id = a.id
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN subjects s ON ta.subject_id = s.id
             JOIN classrooms c ON ta.classroom_id = c.id
             WHERE sub.id = ? AND sub.student_id = ?
             LIMIT 1"
        );
        $stmt->execute([$submissionId, $studentId]);
        return $stmt->fetch();
    }

    public function getByIdForTeacher(int $submissionId, int $teacherId): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT sub.*, a.title, a.assessment_type, a.category, a.start_time, a.duration_minutes,
                    DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE) AS end_time,
                    s.subject_name, c.class_name, u.full_name AS student_name, u.username AS nisn
             FROM assessment_submissions sub
             JOIN assessments a ON sub.assessment_id = a.id
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN subjects s ON ta.subject_id = s.id
             JOIN classrooms c ON ta.classroom_id = c.id
             JOIN users u ON sub.student_id = u.id AND u.is_deleted = 0
             WHERE sub.id = ? AND ta.teacher_id = ?
             LIMIT 1'
        );
        $stmt->execute([$submissionId, $teacherId]);
        return $stmt->fetch();
    }

    /**
     * Penutupan idempoten saat siswa offline melewati waktu selesai + toleransi (AGENTS.md §7C).
     * Mengembalikan true HANYA jika tepat 1 baris berubah (agar hitung nilai PG hanya jalan sekali).
     */
    public function closeExpiredById(int $submissionId, string $endTime): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE assessment_submissions
             SET status = 'Selesai', submitted_at = ?
             WHERE id = ? AND status = 'Sedang Mengerjakan'"
        );
        $stmt->execute([$endTime, $submissionId]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Penutupan idempoten saat siswa menekan tombol Kumpul atau auto-submit JS.
     */
    public function submitByStudent(int $submissionId, int $studentId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE assessment_submissions
             SET status = 'Selesai', submitted_at = NOW()
             WHERE id = ? AND student_id = ? AND status = 'Sedang Mengerjakan'"
        );
        $stmt->execute([$submissionId, $studentId]);
        return $stmt->rowCount() === 1;
    }

    public function updateScore(int $submissionId, float $totalScore, bool $markGraded = false): bool
    {
        $formatted = number_format(max(0, min(100, $totalScore)), 2, '.', '');
        if ($markGraded) {
            $stmt = $this->db->prepare(
                "UPDATE assessment_submissions
                 SET total_score = ?, status = 'Sudah Dinilai', graded_at = NOW()
                 WHERE id = ?"
            );
            return $stmt->execute([$formatted, $submissionId]);
        }

        $stmt = $this->db->prepare('UPDATE assessment_submissions SET total_score = ? WHERE id = ?');
        return $stmt->execute([$formatted, $submissionId]);
    }

    /**
     * Mencari submission terbuka milik asesmen guru yang sudah melewati waktu selesai + toleransi.
     */
    public function getExpiredOpenSubmissionsForTeacher(int $teacherId, int $assessmentId = 0): array
    {
        $tol = AssessmentsModel::EXAM_TOLERANCE_MINUTES;
        $sql = "SELECT sub.id AS submission_id, a.id AS assessment_id, a.category,
                       DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE) AS end_time
                FROM assessment_submissions sub
                JOIN assessments a ON sub.assessment_id = a.id
                JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                WHERE ta.teacher_id = ?
                  AND sub.status = 'Sedang Mengerjakan'
                  AND NOW() > DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE)";
        $params = [$teacherId];
        if ($assessmentId > 0) {
            $sql .= ' AND a.id = ?';
            $params[] = $assessmentId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Monitoring peserta ujian milik guru (seluruh siswa pada rombel asesmen Publish).
     */
    public function getMonitoringList(int $teacherId, int $assessmentId = 0): array
    {
        $sql = "SELECT a.id AS assessment_id, a.title, a.category, a.start_time, a.duration_minutes,
                       DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE) AS end_time,
                       GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE))) AS remaining_seconds,
                       s.subject_name, c.class_name,
                       u.id AS student_id, u.username AS nisn, u.full_name AS student_name,
                       sub.id AS submission_id, sub.started_at, sub.submitted_at, sub.total_score,
                       COALESCE(sub.status, 'Belum Dikerjakan') AS submission_status
                FROM assessments a
                JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
                JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
                LEFT JOIN assessment_submissions sub ON sub.assessment_id = a.id AND sub.student_id = u.id
                WHERE ta.teacher_id = ?
                  AND a.status = 'Publish'";
        $params = [$teacherId];
        if ($assessmentId > 0) {
            $sql .= ' AND a.id = ?';
            $params[] = $assessmentId;
        } else {
            $sql .= ' AND ay.is_active = 1';
        }
        $sql .= ' ORDER BY a.start_time DESC, c.class_name ASC, u.full_name ASC LIMIT 500';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Klausa filter waktu monitoring (berbasis waktu server WIT MySQL).
     */
    private function buildMonitoringScopeClause(string $scope): string
    {
        $tol = AssessmentsModel::EXAM_TOLERANCE_MINUTES;
        $ongoingExpr = "(NOW() >= a.start_time AND NOW() <= DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE))";
        $todayExpr = '(DATE(a.start_time) = CURDATE())';

        return match ($scope) {
            'ongoing' => " AND {$ongoingExpr}",
            'today' => " AND {$todayExpr}",
            'priority' => " AND ({$ongoingExpr} OR {$todayExpr})",
            default => '',
        };
    }

    /**
     * Statistik 4 status peserta untuk halaman Monitoring (1 query agregasi tanpa tarik seluruh baris).
     *
     * @return array{working: int, done: int, graded: int, not_started: int}
     */
    public function getMonitoringStats(
        int $teacherId,
        int $assessmentId = 0,
        int $academicYearId = 0,
        string $scope = 'all'
    ): array {
        $sql = "SELECT
                    SUM(CASE WHEN sub.status = 'Sedang Mengerjakan' THEN 1 ELSE 0 END) AS working,
                    SUM(CASE WHEN sub.status = 'Selesai' THEN 1 ELSE 0 END) AS done,
                    SUM(CASE WHEN sub.status = 'Sudah Dinilai' THEN 1 ELSE 0 END) AS graded,
                    SUM(CASE WHEN sub.status IS NULL OR sub.status = 'Belum Dikerjakan' THEN 1 ELSE 0 END) AS not_started
                FROM assessments a
                JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
                JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
                LEFT JOIN assessment_submissions sub ON sub.assessment_id = a.id AND sub.student_id = u.id
                WHERE ta.teacher_id = ? AND a.status = 'Publish'";
        $params = [$teacherId];
        if ($assessmentId > 0) {
            $sql .= ' AND a.id = ?';
            $params[] = $assessmentId;
        } else {
            if ($academicYearId > 0) {
                $sql .= ' AND ay.id = ?';
                $params[] = $academicYearId;
            } else {
                $sql .= ' AND ay.is_active = 1';
            }
            $sql .= $this->buildMonitoringScopeClause($scope);
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];
        return [
            'working' => (int) ($row['working'] ?? 0),
            'done' => (int) ($row['done'] ?? 0),
            'graded' => (int) ($row['graded'] ?? 0),
            'not_started' => (int) ($row['not_started'] ?? 0),
        ];
    }

    public function countMonitoringFiltered(
        int $teacherId,
        int $assessmentId = 0,
        string $search = '',
        string $status = '',
        int $academicYearId = 0,
        string $scope = 'all'
    ): int {
        $sql = "SELECT COUNT(*)
                FROM assessments a
                JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
                JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
                LEFT JOIN assessment_submissions sub ON sub.assessment_id = a.id AND sub.student_id = u.id
                WHERE ta.teacher_id = ? AND a.status = 'Publish'";
        $params = [$teacherId];
        if ($assessmentId > 0) {
            $sql .= ' AND a.id = ?';
            $params[] = $assessmentId;
        } else {
            if ($academicYearId > 0) {
                $sql .= ' AND ay.id = ?';
                $params[] = $academicYearId;
            } else {
                $sql .= ' AND ay.is_active = 1';
            }
            $sql .= $this->buildMonitoringScopeClause($scope);
        }
        if (in_array($status, ['Sedang Mengerjakan', 'Selesai', 'Sudah Dinilai', 'Belum Dikerjakan'], true)) {
            $sql .= " AND COALESCE(sub.status, 'Belum Dikerjakan') = ?";
            $params[] = $status;
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (u.full_name LIKE ? OR u.username LIKE ? OR c.class_name LIKE ? OR a.title LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getMonitoringListPaginated(
        int $teacherId,
        int $assessmentId = 0,
        int $limit = 15,
        int $offset = 0,
        string $search = '',
        string $status = '',
        int $academicYearId = 0,
        string $scope = 'all'
    ): array {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $tol = AssessmentsModel::EXAM_TOLERANCE_MINUTES;

        $sql = "SELECT a.id AS assessment_id, a.title, a.category, a.start_time, a.duration_minutes,
                       DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE) AS end_time,
                       GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE))) AS remaining_seconds,
                       s.subject_name, c.class_name,
                       u.id AS student_id, u.username AS nisn, u.full_name AS student_name,
                       sub.id AS submission_id, sub.started_at, sub.submitted_at, sub.total_score,
                       COALESCE(sub.status, 'Belum Dikerjakan') AS submission_status
                FROM assessments a
                JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
                JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
                LEFT JOIN assessment_submissions sub ON sub.assessment_id = a.id AND sub.student_id = u.id
                WHERE ta.teacher_id = ? AND a.status = 'Publish'";
        $intParams = [$teacherId];
        $strParams = [];

        if ($assessmentId > 0) {
            $sql .= ' AND a.id = ?';
            $intParams[] = $assessmentId;
        } else {
            if ($academicYearId > 0) {
                $sql .= ' AND ay.id = ?';
                $intParams[] = $academicYearId;
            } else {
                $sql .= ' AND ay.is_active = 1';
            }
            $sql .= $this->buildMonitoringScopeClause($scope);
        }
        if (in_array($status, ['Sedang Mengerjakan', 'Selesai', 'Sudah Dinilai', 'Belum Dikerjakan'], true)) {
            $sql .= " AND COALESCE(sub.status, 'Belum Dikerjakan') = ?";
            $strParams[] = $status;
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (u.full_name LIKE ? OR u.username LIKE ? OR c.class_name LIKE ? OR a.title LIKE ?)';
            array_push($strParams, $like, $like, $like, $like);
        }

        $sql .= " ORDER BY (NOW() >= a.start_time AND NOW() <= DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE)) DESC,
                           a.start_time DESC, c.class_name ASC, u.full_name ASC
                  LIMIT ? OFFSET ?";
        $stmt = $this->db->prepare($sql);
        $idx = 1;
        foreach ($intParams as $v) {
            $stmt->bindValue($idx++, $v, \PDO::PARAM_INT);
        }
        foreach ($strParams as $v) {
            $stmt->bindValue($idx++, $v, \PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $limit, \PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getManualGradingQueue(int $teacherId): array
    {
        $stmt = $this->db->prepare(
            "SELECT sub.id AS submission_id, sub.assessment_id, sub.student_id, sub.status,
                    sub.total_score, sub.submitted_at, sub.graded_at,
                    a.title, a.category, a.assessment_type,
                    s.subject_name, c.class_name,
                    u.full_name AS student_name, u.username AS nisn
             FROM assessment_submissions sub
             JOIN assessments a ON sub.assessment_id = a.id
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN users u ON sub.student_id = u.id AND u.is_deleted = 0
             WHERE ta.teacher_id = ?
               AND a.category IN ('Esai', 'Portofolio', 'Proyek')
               AND sub.status IN ('Selesai', 'Sudah Dinilai')
             ORDER BY (sub.status = 'Selesai') DESC, sub.submitted_at DESC
             LIMIT 200"
        );
        $stmt->execute([$teacherId]);
        return $stmt->fetchAll();
    }

    public function countManualGradingQueue(int $teacherId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM assessment_submissions sub
             JOIN assessments a ON sub.assessment_id = a.id
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN users u ON sub.student_id = u.id AND u.is_deleted = 0
             WHERE ta.teacher_id = ?
               AND a.category IN ('Esai', 'Portofolio', 'Proyek')
               AND sub.status IN ('Selesai', 'Sudah Dinilai')"
        );
        $stmt->execute([$teacherId]);
        return (int) $stmt->fetchColumn();
    }

    public function getManualGradingQueuePaginated(int $teacherId, int $limit = 12, int $offset = 0): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $stmt = $this->db->prepare(
            "SELECT sub.id AS submission_id, sub.assessment_id, sub.student_id, sub.status,
                    sub.total_score, sub.submitted_at, sub.graded_at,
                    a.title, a.category, a.assessment_type,
                    s.subject_name, c.class_name,
                    u.full_name AS student_name, u.username AS nisn
             FROM assessment_submissions sub
             JOIN assessments a ON sub.assessment_id = a.id
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN users u ON sub.student_id = u.id AND u.is_deleted = 0
             WHERE ta.teacher_id = ?
               AND a.category IN ('Esai', 'Portofolio', 'Proyek')
               AND sub.status IN ('Selesai', 'Sudah Dinilai')
             ORDER BY (sub.status = 'Selesai') DESC, sub.submitted_at DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->bindValue(1, $teacherId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countPendingGradingForTeacher(int $teacherId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total
             FROM assessment_submissions sub
             JOIN assessments a ON sub.assessment_id = a.id
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN users u ON sub.student_id = u.id AND u.is_deleted = 0
             WHERE ta.teacher_id = ?
               AND a.category IN ('Esai', 'Portofolio', 'Proyek')
               AND sub.status = 'Selesai'"
        );
        $stmt->execute([$teacherId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Rekap daftar nilai guru per asesmen (PG: status Selesai dihitung final; Non-PG: Sudah Dinilai).
     */
    public function getGradeSummaryByTeacher(int $teacherId, int $academicYearId = 0): array
    {
        $sql = "SELECT a.id AS assessment_id, a.title, a.assessment_type, a.category, a.start_time,
                       s.subject_name, c.class_name,
                       COUNT(DISTINCT CASE
                           WHEN (a.category = 'Pilihan Ganda' AND sub.status IN ('Selesai', 'Sudah Dinilai'))
                             OR (a.category <> 'Pilihan Ganda' AND sub.status = 'Sudah Dinilai')
                           THEN sub.student_id END) AS graded_count,
                       ROUND(AVG(CASE
                           WHEN (a.category = 'Pilihan Ganda' AND sub.status IN ('Selesai', 'Sudah Dinilai'))
                             OR (a.category <> 'Pilihan Ganda' AND sub.status = 'Sudah Dinilai')
                           THEN sub.total_score END), 2) AS avg_score,
                       MAX(CASE
                           WHEN (a.category = 'Pilihan Ganda' AND sub.status IN ('Selesai', 'Sudah Dinilai'))
                             OR (a.category <> 'Pilihan Ganda' AND sub.status = 'Sudah Dinilai')
                           THEN sub.total_score END) AS max_score,
                       MIN(CASE
                           WHEN (a.category = 'Pilihan Ganda' AND sub.status IN ('Selesai', 'Sudah Dinilai'))
                             OR (a.category <> 'Pilihan Ganda' AND sub.status = 'Sudah Dinilai')
                           THEN sub.total_score END) AS min_score
                FROM assessments a
                JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                LEFT JOIN assessment_submissions sub ON sub.assessment_id = a.id
                LEFT JOIN users u ON sub.student_id = u.id AND u.is_deleted = 0
                WHERE ta.teacher_id = ?
                  AND a.status = 'Publish'";
        $params = [$teacherId];
        if ($academicYearId > 0) {
            $sql .= ' AND ay.id = ?';
            $params[] = $academicYearId;
        } else {
            $sql .= ' AND ay.is_active = 1';
        }
        $sql .= ' GROUP BY a.id, a.title, a.assessment_type, a.category, a.start_time, s.subject_name, c.class_name
                  ORDER BY a.start_time DESC, a.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countGradeSummaryByTeacher(int $teacherId, int $academicYearId = 0): int
    {
        $sql = "SELECT COUNT(*)
                FROM assessments a
                JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                WHERE ta.teacher_id = ? AND a.status = 'Publish'";
        $params = [$teacherId];
        if ($academicYearId > 0) {
            $sql .= ' AND ay.id = ?';
            $params[] = $academicYearId;
        } else {
            $sql .= ' AND ay.is_active = 1';
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getGradeSummaryPaginated(int $teacherId, int $limit = 15, int $offset = 0, int $academicYearId = 0): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        $sql = "SELECT a.id AS assessment_id, a.title, a.assessment_type, a.category, a.start_time,
                       s.subject_name, c.class_name,
                       COUNT(DISTINCT CASE
                           WHEN (a.category = 'Pilihan Ganda' AND sub.status IN ('Selesai', 'Sudah Dinilai'))
                             OR (a.category <> 'Pilihan Ganda' AND sub.status = 'Sudah Dinilai')
                           THEN sub.student_id END) AS graded_count,
                       ROUND(AVG(CASE
                           WHEN (a.category = 'Pilihan Ganda' AND sub.status IN ('Selesai', 'Sudah Dinilai'))
                             OR (a.category <> 'Pilihan Ganda' AND sub.status = 'Sudah Dinilai')
                           THEN sub.total_score END), 2) AS avg_score,
                       MAX(CASE
                           WHEN (a.category = 'Pilihan Ganda' AND sub.status IN ('Selesai', 'Sudah Dinilai'))
                             OR (a.category <> 'Pilihan Ganda' AND sub.status = 'Sudah Dinilai')
                           THEN sub.total_score END) AS max_score,
                       MIN(CASE
                           WHEN (a.category = 'Pilihan Ganda' AND sub.status IN ('Selesai', 'Sudah Dinilai'))
                             OR (a.category <> 'Pilihan Ganda' AND sub.status = 'Sudah Dinilai')
                           THEN sub.total_score END) AS min_score
                FROM assessments a
                JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                LEFT JOIN assessment_submissions sub ON sub.assessment_id = a.id
                LEFT JOIN users u ON sub.student_id = u.id AND u.is_deleted = 0
                WHERE ta.teacher_id = ?
                  AND a.status = 'Publish'";
        $intParams = [$teacherId];
        if ($academicYearId > 0) {
            $sql .= ' AND ay.id = ?';
            $intParams[] = $academicYearId;
        } else {
            $sql .= ' AND ay.is_active = 1';
        }
        $sql .= ' GROUP BY a.id, a.title, a.assessment_type, a.category, a.start_time, s.subject_name, c.class_name
                  ORDER BY a.start_time DESC, a.id DESC
                  LIMIT ? OFFSET ?';

        $stmt = $this->db->prepare($sql);
        $idx = 1;
        foreach ($intParams as $v) {
            $stmt->bindValue($idx++, $v, \PDO::PARAM_INT);
        }
        $stmt->bindValue($idx++, $limit, \PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countStudentScoresForAssessment(int $assessmentId, int $teacherId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM assessments a
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
             JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
             WHERE a.id = ? AND ta.teacher_id = ?"
        );
        $stmt->execute([$assessmentId, $teacherId]);
        return (int) $stmt->fetchColumn();
    }

    public function getStudentScoresPaginated(int $assessmentId, int $teacherId, int $limit = 15, int $offset = 0): array
    {
        $limit = max(1, min(500, $limit));
        $offset = max(0, $offset);
        $stmt = $this->db->prepare(
            "SELECT u.id AS student_id, u.username AS nisn, u.full_name AS student_name,
                    sub.id AS submission_id, COALESCE(sub.status, 'Belum Dikerjakan') AS status,
                    sub.total_score, sub.started_at, sub.submitted_at, sub.graded_at
             FROM assessments a
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
             JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
             LEFT JOIN assessment_submissions sub ON sub.assessment_id = a.id AND sub.student_id = u.id
             WHERE a.id = ? AND ta.teacher_id = ?
             ORDER BY u.full_name ASC
             LIMIT ? OFFSET ?"
        );
        $stmt->bindValue(1, $assessmentId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $teacherId, \PDO::PARAM_INT);
        $stmt->bindValue(3, $limit, \PDO::PARAM_INT);
        $stmt->bindValue(4, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getStudentScoresForAssessment(int $assessmentId, int $teacherId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id AS student_id, u.username AS nisn, u.full_name AS student_name,
                    sub.id AS submission_id, COALESCE(sub.status, 'Belum Dikerjakan') AS status,
                    sub.total_score, sub.started_at, sub.submitted_at, sub.graded_at
             FROM assessments a
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
             JOIN users u ON sc.student_id = u.id AND u.is_deleted = 0 AND u.role = 'Siswa'
             LEFT JOIN assessment_submissions sub ON sub.assessment_id = a.id AND sub.student_id = u.id
             WHERE a.id = ? AND ta.teacher_id = ?
             ORDER BY u.full_name ASC"
        );
        $stmt->execute([$assessmentId, $teacherId]);
        return $stmt->fetchAll();
    }

    public function getStudentHistory(int $studentId): array
    {
        $tol = AssessmentsModel::EXAM_TOLERANCE_MINUTES;
        $stmt = $this->db->prepare(
            "SELECT sub.id AS submission_id, sub.assessment_id, sub.status, sub.total_score,
                    sub.started_at, sub.submitted_at, sub.graded_at,
                    a.title, a.assessment_type, a.category, a.start_time, a.duration_minutes,
                    DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE) AS end_time,
                    (NOW() > DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE)) AS is_after_tolerance,
                    s.subject_name, c.class_name
             FROM assessment_submissions sub
             JOIN assessments a ON sub.assessment_id = a.id
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             WHERE sub.student_id = ?
             ORDER BY sub.submitted_at DESC, sub.started_at DESC, sub.id DESC
             LIMIT 200"
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }
}
