<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class AssessmentsModel
{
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
}
