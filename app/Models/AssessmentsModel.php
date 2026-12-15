<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class AssessmentsModel
{
    // Konstanta tunggal toleransi keterlambatan jaringan sesuai AGENTS.md §8
    public const EXAM_TOLERANCE_MINUTES = 5;

    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function countActiveAssessments(): int
    {
        $stmt = $this->db->query(
            "SELECT COUNT(*) AS total
             FROM assessments a
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_active = 1 AND ay.is_deleted = 0
             JOIN users u ON ta.teacher_id = u.id AND u.is_deleted = 0
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             WHERE a.status = 'Publish'"
        );
        $result = $stmt->fetch();
        return (int) ($result['total'] ?? 0);
    }

    public function getTeacherAssignmentsForTeacher(int $teacherId, int $academicYearId = 0): array
    {
        if ($academicYearId > 0) {
            $stmt = $this->db->prepare(
                'SELECT ta.id, ta.subject_id, ta.classroom_id, ta.academic_year_id,
                        s.subject_name, c.class_name, ay.year_name, ay.semester
                 FROM teacher_assignments ta
                 JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                 JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                 JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                 WHERE ta.teacher_id = ? AND ay.id = ?
                 ORDER BY s.subject_name ASC, c.class_name ASC'
            );
            $stmt->execute([$teacherId, $academicYearId]);
            return $stmt->fetchAll();
        }

        $stmt = $this->db->prepare(
            'SELECT ta.id, ta.subject_id, ta.classroom_id, ta.academic_year_id,
                    s.subject_name, c.class_name, ay.year_name, ay.semester
             FROM teacher_assignments ta
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0 AND ay.is_active = 1
             WHERE ta.teacher_id = ?
             ORDER BY s.subject_name ASC, c.class_name ASC'
        );
        $stmt->execute([$teacherId]);
        return $stmt->fetchAll();
    }

    public function teacherOwnsAssignmentId(int $teacherId, int $assignmentId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1
             FROM teacher_assignments ta
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE ta.id = ? AND ta.teacher_id = ?
             LIMIT 1'
        );
        $stmt->execute([$assignmentId, $teacherId]);
        return (bool) $stmt->fetchColumn();
    }

    public function getServerUnixNow(): int
    {
        $stmt = $this->db->query('SELECT UNIX_TIMESTAMP(NOW())');
        return (int) $stmt->fetchColumn();
    }

    public function getByTeacher(int $teacherId, int $academicYearId = 0): array
    {
        $tol = self::EXAM_TOLERANCE_MINUTES;
        $sql = "SELECT a.id, a.teacher_assignment_id, a.title, a.assessment_type, a.category,
                       a.start_time, a.duration_minutes, a.status,
                       DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE) AS end_time,
                       DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE) AS tolerance_end_time,
                       TIMESTAMPDIFF(SECOND, NOW(), a.start_time) AS seconds_until_start,
                       TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE)) AS remaining_seconds,
                       TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE)) AS tolerance_remaining_seconds,
                       (NOW() >= a.start_time AND NOW() <= DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE)) AS is_ongoing,
                       (DATE(a.start_time) = CURDATE()) AS is_today,
                       UNIX_TIMESTAMP(NOW()) AS server_unix_now,
                       ta.subject_id, ta.classroom_id, ta.academic_year_id,
                       s.subject_name, c.class_name, ay.year_name, ay.semester,
                       (SELECT COUNT(*) FROM assessment_items ai WHERE ai.assessment_id = a.id) AS item_count,
                       (SELECT COUNT(*) FROM assessment_submissions sub WHERE sub.assessment_id = a.id) AS submission_count
                FROM assessments a
                JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                WHERE ta.teacher_id = ?";
        $params = [$teacherId];
        if ($academicYearId > 0) {
            $sql .= ' AND ay.id = ?';
            $params[] = $academicYearId;
        } else {
            $sql .= ' AND ay.is_active = 1';
        }
        $sql .= ' ORDER BY a.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Klausa filter rentang waktu daftar asesmen (berbasis waktu server WIT).
     */
    private function buildAssessmentScopeClause(string $scope): string
    {
        $tol = self::EXAM_TOLERANCE_MINUTES;
        $endTolExpr = "DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE)";

        return match ($scope) {
            'ongoing' => " AND a.status = 'Publish' AND a.start_time IS NOT NULL AND NOW() >= a.start_time AND NOW() <= {$endTolExpr}",
            'today' => ' AND a.start_time IS NOT NULL AND DATE(a.start_time) = CURDATE()',
            'upcoming' => ' AND a.start_time IS NOT NULL AND a.start_time > NOW()',
            'past' => " AND a.start_time IS NOT NULL AND NOW() > {$endTolExpr}",
            default => '',
        };
    }

    /**
     * Ringkasan total asesmen & hitungan per tab waktu milik guru pada semester terpilih (1 query agregasi).
     *
     * @return array{total: int, publish: int, draft: int, ongoing: int, today: int, upcoming: int, past: int}
     */
    public function getStatsByTeacher(int $teacherId, int $academicYearId = 0): array
    {
        $tol = self::EXAM_TOLERANCE_MINUTES;
        $endTolExpr = "DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE)";

        $sql = "SELECT COUNT(*) AS total,
                       SUM(CASE WHEN a.status = 'Publish' THEN 1 ELSE 0 END) AS pub_cnt,
                       SUM(CASE WHEN a.status = 'Publish' AND a.start_time IS NOT NULL AND NOW() >= a.start_time AND NOW() <= {$endTolExpr} THEN 1 ELSE 0 END) AS ongoing_cnt,
                       SUM(CASE WHEN a.start_time IS NOT NULL AND DATE(a.start_time) = CURDATE() THEN 1 ELSE 0 END) AS today_cnt,
                       SUM(CASE WHEN a.start_time IS NOT NULL AND a.start_time > NOW() THEN 1 ELSE 0 END) AS upcoming_cnt,
                       SUM(CASE WHEN a.start_time IS NOT NULL AND NOW() > {$endTolExpr} THEN 1 ELSE 0 END) AS past_cnt
                FROM assessments a
                JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                WHERE ta.teacher_id = ?";
        $params = [$teacherId];
        if ($academicYearId > 0) {
            $sql .= ' AND ay.id = ?';
            $params[] = $academicYearId;
        } else {
            $sql .= ' AND ay.is_active = 1';
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];
        $total = (int) ($row['total'] ?? 0);
        $pub = (int) ($row['pub_cnt'] ?? 0);
        return [
            'total' => $total,
            'publish' => $pub,
            'draft' => max(0, $total - $pub),
            'ongoing' => (int) ($row['ongoing_cnt'] ?? 0),
            'today' => (int) ($row['today_cnt'] ?? 0),
            'upcoming' => (int) ($row['upcoming_cnt'] ?? 0),
            'past' => (int) ($row['past_cnt'] ?? 0),
        ];
    }

    public function countByTeacherFiltered(
        int $teacherId,
        string $search = '',
        string $status = '',
        int $academicYearId = 0,
        string $scope = 'all'
    ): int {
        $sql = "SELECT COUNT(*)
                FROM assessments a
                JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                WHERE ta.teacher_id = ?";
        $params = [$teacherId];
        if ($academicYearId > 0) {
            $sql .= ' AND ay.id = ?';
            $params[] = $academicYearId;
        } else {
            $sql .= ' AND ay.is_active = 1';
        }
        $sql .= $this->buildAssessmentScopeClause($scope);
        if (in_array($status, ['Draft', 'Publish'], true)) {
            $sql .= ' AND a.status = ?';
            $params[] = $status;
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (a.title LIKE ? OR s.subject_name LIKE ? OR c.class_name LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getByTeacherPaginated(
        int $teacherId,
        int $limit = 12,
        int $offset = 0,
        string $search = '',
        string $status = '',
        int $academicYearId = 0,
        string $scope = 'all'
    ): array {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $tol = self::EXAM_TOLERANCE_MINUTES;
        $endTolExpr = "DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE)";

        $sql = "SELECT a.id, a.teacher_assignment_id, a.title, a.assessment_type, a.category,
                       a.start_time, a.duration_minutes, a.status,
                       DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE) AS end_time,
                       {$endTolExpr} AS tolerance_end_time,
                       (a.status = 'Publish' AND a.start_time IS NOT NULL AND NOW() >= a.start_time AND NOW() <= {$endTolExpr}) AS is_ongoing,
                       (a.start_time IS NOT NULL AND NOW() > {$endTolExpr}) AS is_past,
                       ta.subject_id, ta.classroom_id, ta.academic_year_id,
                       s.subject_name, c.class_name, ay.year_name, ay.semester,
                       (SELECT COUNT(*) FROM assessment_items ai WHERE ai.assessment_id = a.id) AS item_count,
                       (SELECT COUNT(*) FROM assessment_submissions sub WHERE sub.assessment_id = a.id) AS submission_count
                FROM assessments a
                JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
                WHERE ta.teacher_id = ?";
        $intParams = [$teacherId];
        $strParams = [];

        if ($academicYearId > 0) {
            $sql .= ' AND ay.id = ?';
            $intParams[] = $academicYearId;
        } else {
            $sql .= ' AND ay.is_active = 1';
        }
        $sql .= $this->buildAssessmentScopeClause($scope);
        if (in_array($status, ['Draft', 'Publish'], true)) {
            $sql .= ' AND a.status = ?';
            $strParams[] = $status;
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (a.title LIKE ? OR s.subject_name LIKE ? OR c.class_name LIKE ?)';
            array_push($strParams, $like, $like, $like);
        }

        // Prioritas urutan: sedang berlangsung paling atas, lalu Draft/akan datang, lalu terbaru
        $sql .= " ORDER BY (a.status = 'Publish' AND a.start_time IS NOT NULL AND NOW() >= a.start_time AND NOW() <= {$endTolExpr}) DESC,
                           (a.status = 'Draft') DESC,
                           a.start_time DESC, a.id DESC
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

    public function getByIdForTeacher(int $assessmentId, int $teacherId): array|false
    {
        $tol = self::EXAM_TOLERANCE_MINUTES;
        $stmt = $this->db->prepare(
            "SELECT a.id, a.teacher_assignment_id, a.title, a.assessment_type, a.category,
                    a.start_time, a.duration_minutes, a.status,
                    DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE) AS end_time,
                    (NOW() > DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE)) AS is_after_tolerance,
                    ta.subject_id, ta.classroom_id, ta.academic_year_id,
                    s.subject_name, c.class_name, ay.year_name, ay.semester,
                    (SELECT COUNT(*) FROM assessment_items ai WHERE ai.assessment_id = a.id) AS item_count,
                    (SELECT COUNT(*) FROM assessment_submissions sub WHERE sub.assessment_id = a.id) AS submission_count
             FROM assessments a
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE a.id = ? AND ta.teacher_id = ?
             LIMIT 1"
        );
        $stmt->execute([$assessmentId, $teacherId]);
        return $stmt->fetch();
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO assessments (teacher_assignment_id, title, assessment_type, category, start_time, duration_minutes, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'Draft')"
            );
            $ok = $stmt->execute([
                (int) $data['teacher_assignment_id'],
                (string) $data['title'],
                (string) $data['assessment_type'],
                (string) $data['category'],
                $data['start_time'],
                (int) $data['duration_minutes'],
            ]);
            return $ok ? (int) $this->db->lastInsertId() : 0;
        } catch (\PDOException $e) {
            error_log('AssessmentsModel::create gagal: ' . $e->getCode());
            return 0;
        }
    }

    public function update(int $assessmentId, int $teacherId, array $data): bool
    {
        try {
            $stmt = $this->db->prepare(
                "UPDATE assessments a
                 JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                 SET a.title = ?, a.assessment_type = ?, a.start_time = ?, a.duration_minutes = ?
                 WHERE a.id = ? AND ta.teacher_id = ? AND a.status = 'Draft'"
            );
            $stmt->execute([
                (string) $data['title'],
                (string) $data['assessment_type'],
                $data['start_time'],
                (int) $data['duration_minutes'],
                $assessmentId,
                $teacherId,
            ]);
            return $stmt->rowCount() >= 0;
        } catch (\PDOException $e) {
            error_log('AssessmentsModel::update gagal: ' . $e->getCode());
            return false;
        }
    }

    public function publish(int $assessmentId, int $teacherId): bool
    {
        try {
            $stmt = $this->db->prepare(
                "UPDATE assessments a
                 JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                 SET a.status = 'Publish'
                 WHERE a.id = ? AND ta.teacher_id = ? AND a.status = 'Draft'"
            );
            $stmt->execute([$assessmentId, $teacherId]);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('AssessmentsModel::publish gagal: ' . $e->getCode());
            return false;
        }
    }

    public function deleteDraft(int $assessmentId, int $teacherId): bool
    {
        try {
            $this->db->beginTransaction();

            $check = $this->getByIdForTeacher($assessmentId, $teacherId);
            if (!$check || $check['status'] !== 'Draft' || (int) $check['submission_count'] > 0) {
                $this->db->rollBack();
                return false;
            }

            $delItems = $this->db->prepare('DELETE FROM assessment_items WHERE assessment_id = ?');
            $delItems->execute([$assessmentId]);

            $delAssessment = $this->db->prepare("DELETE FROM assessments WHERE id = ? AND status = 'Draft'");
            $delAssessment->execute([$assessmentId]);

            $this->db->commit();
            return $delAssessment->rowCount() > 0;
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('AssessmentsModel::deleteDraft gagal: ' . $e->getCode());
            return false;
        }
    }

    /**
     * Daftar asesmen Publish yang tersedia bagi siswa sesuai kelas & tahun ajaran aktif.
     */
    public function getAvailableForStudent(int $studentId, int $academicYearId): array
    {
        $tol = self::EXAM_TOLERANCE_MINUTES;
        $stmt = $this->db->prepare(
            "SELECT a.id, a.title, a.assessment_type, a.category, a.start_time, a.duration_minutes, a.status,
                    DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE) AS end_time,
                    (NOW() < a.start_time) AS is_before_start,
                    (NOW() >= a.start_time AND NOW() <= DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE)) AS is_open,
                    (NOW() > DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE)) AS is_expired,
                    (NOW() > DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE)) AS is_after_tolerance,
                    TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE)) AS remaining_seconds,
                    s.subject_name, c.class_name, u.full_name AS teacher_name,
                    sub.id AS submission_id, sub.started_at, sub.submitted_at, sub.total_score,
                    COALESCE(sub.status, 'Belum Dikerjakan') AS submission_status,
                    (SELECT COUNT(*) FROM assessment_items ai WHERE ai.assessment_id = a.id) AS item_count
             FROM assessments a
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN users u ON ta.teacher_id = u.id AND u.is_deleted = 0
             JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
             LEFT JOIN assessment_submissions sub ON sub.assessment_id = a.id AND sub.student_id = sc.student_id
             WHERE sc.student_id = ?
               AND sc.academic_year_id = ?
               AND a.status = 'Publish'
             ORDER BY a.start_time DESC, a.id DESC"
        );
        $stmt->execute([$studentId, $academicYearId]);
        return $stmt->fetchAll();
    }

    /**
     * Memverifikasi siswa berhak mengakses asesmen ini dan mengambil waktu server terkini.
     */
    public function getForStudentById(int $assessmentId, int $studentId): array|false
    {
        $tol = self::EXAM_TOLERANCE_MINUTES;
        $stmt = $this->db->prepare(
            "SELECT a.id, a.title, a.assessment_type, a.category, a.start_time, a.duration_minutes, a.status,
                    DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE) AS end_time,
                    (NOW() >= a.start_time AND NOW() <= DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE)) AS is_open,
                    (NOW() <= DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE)) AS is_within_tolerance,
                    (NOW() > DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL {$tol} MINUTE)) AS is_after_tolerance,
                    GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE))) AS remaining_seconds,
                    s.subject_name, c.class_name, u.full_name AS teacher_name
             FROM assessments a
             JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
             JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
             JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
             JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
             JOIN users u ON ta.teacher_id = u.id AND u.is_deleted = 0
             JOIN academic_years ay ON ta.academic_year_id = ay.id AND ay.is_deleted = 0
             WHERE a.id = ?
               AND sc.student_id = ?
               AND a.status = 'Publish'
             LIMIT 1"
        );
        $stmt->execute([$assessmentId, $studentId]);
        return $stmt->fetch();
    }
}
