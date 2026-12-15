<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class NavbarModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Pencarian lintas modul terbatas sesuai role (maks 8 baris per kategori).
     *
     * @return array<int, array{group: string, icon: string, items: array<int, array{title: string, subtitle: string, url: string, badge: string}>}>
     */
    public function searchForRole(string $role, int $userId, int $activeYearId, string $query): array
    {
        $q = trim($query);
        if ($q === '' || mb_strlen($q, 'UTF-8') < 2) {
            return [];
        }
        $like = '%' . $q . '%';
        $groups = [];

        if ($role === 'SuperAdmin' || $role === 'Admin') {
            $rolesAllowed = $role === 'SuperAdmin'
                ? "('SuperAdmin','Admin','Guru','Siswa')"
                : "('Guru','Siswa')";
            $stmt = $this->db->prepare(
                "SELECT id, username, full_name, role
                 FROM users
                 WHERE is_deleted = 0 AND role IN {$rolesAllowed}
                   AND (full_name LIKE ? OR username LIKE ?)
                 ORDER BY full_name ASC
                 LIMIT 8"
            );
            $stmt->execute([$like, $like]);
            $rows = $stmt->fetchAll();
            if (!empty($rows)) {
                $items = [];
                foreach ($rows as $r) {
                    $rRole = (string) $r['role'];
                    $url = match ($rRole) {
                        'SuperAdmin', 'Admin' => '/administrator/user/admin?q=' . urlencode((string) $r['username']),
                        'Guru' => '/admin/guru?q=' . urlencode((string) $r['username']),
                        default => '/admin/siswa?q=' . urlencode((string) $r['username']),
                    };
                    $items[] = [
                        'title' => (string) $r['full_name'],
                        'subtitle' => 'Username: ' . (string) $r['username'],
                        'url' => $url,
                        'badge' => $rRole,
                    ];
                }
                $groups[] = ['group' => 'Akun Pengguna', 'icon' => 'ri-user-search-line', 'items' => $items];
            }

            $stmtC = $this->db->prepare('SELECT id, class_name FROM classrooms WHERE is_deleted = 0 AND class_name LIKE ? ORDER BY class_name ASC LIMIT 8');
            $stmtC->execute([$like]);
            $cRows = $stmtC->fetchAll();
            if (!empty($cRows)) {
                $items = array_map(static fn (array $r): array => [
                    'title' => 'Kelas ' . (string) $r['class_name'],
                    'subtitle' => 'Master Kelas & Rombel Siswa',
                    'url' => '/admin/kelas',
                    'badge' => 'Kelas',
                ], $cRows);
                $groups[] = ['group' => 'Kelas', 'icon' => 'ri-home-6-line', 'items' => $items];
            }

            $stmtS = $this->db->prepare('SELECT id, subject_name FROM subjects WHERE is_deleted = 0 AND subject_name LIKE ? ORDER BY subject_name ASC LIMIT 8');
            $stmtS->execute([$like]);
            $sRows = $stmtS->fetchAll();
            if (!empty($sRows)) {
                $items = array_map(static fn (array $r): array => [
                    'title' => (string) $r['subject_name'],
                    'subtitle' => 'Master Mata Pelajaran',
                    'url' => '/admin/mata-pelajaran',
                    'badge' => 'Mapel',
                ], $sRows);
                $groups[] = ['group' => 'Mata Pelajaran', 'icon' => 'ri-book-2-line', 'items' => $items];
            }

            if ($role === 'SuperAdmin') {
                $stmtL = $this->db->prepare(
                    'SELECT al.action, al.ip_address, al.created_at, COALESCE(u.full_name, \'Sistem\') AS actor
                     FROM access_logs al
                     LEFT JOIN users u ON al.user_id = u.id
                     WHERE al.action LIKE ? OR COALESCE(u.full_name, \'\') LIKE ?
                     ORDER BY al.created_at DESC, al.id DESC
                     LIMIT 6'
                );
                $stmtL->execute([$like, $like]);
                $lRows = $stmtL->fetchAll();
                if (!empty($lRows)) {
                    $items = array_map(static fn (array $r): array => [
                        'title' => (string) $r['action'],
                        'subtitle' => (string) $r['actor'] . ' · ' . (string) $r['ip_address'] . ' · ' . (string) $r['created_at'],
                        'url' => '/administrator/logs?q=' . urlencode($q),
                        'badge' => 'Log',
                    ], $lRows);
                    $groups[] = ['group' => 'Log Aktivitas', 'icon' => 'ri-mac-line', 'items' => $items];
                }
            }
            return $groups;
        }

        if ($role === 'Guru') {
            $stmtA = $this->db->prepare(
                'SELECT a.id, a.title, a.status, a.category, s.subject_name, c.class_name
                 FROM assessments a
                 JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                 JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                 JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                 WHERE ta.teacher_id = ? AND (a.title LIKE ? OR s.subject_name LIKE ? OR c.class_name LIKE ?)
                 ORDER BY a.start_time DESC, a.id DESC
                 LIMIT 8'
            );
            $stmtA->execute([$userId, $like, $like, $like]);
            $aRows = $stmtA->fetchAll();
            if (!empty($aRows)) {
                $items = array_map(static fn (array $r): array => [
                    'title' => (string) $r['title'],
                    'subtitle' => (string) $r['subject_name'] . ' · Kelas ' . (string) $r['class_name'] . ' · ' . (string) $r['category'],
                    'url' => '/guru/daftar-asesmen/soal/' . (int) $r['id'],
                    'badge' => (string) $r['status'],
                ], $aRows);
                $groups[] = ['group' => 'Asesmen Saya', 'icon' => 'ri-file-list-3-line', 'items' => $items];
            }

            $stmtM = $this->db->prepare(
                'SELECT tm.id, tm.title, tm.status, s.subject_name, c.class_name
                 FROM teaching_materials tm
                 JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                 JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                 JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                 WHERE ta.teacher_id = ? AND (tm.title LIKE ? OR s.subject_name LIKE ? OR c.class_name LIKE ?)
                 ORDER BY tm.created_at DESC, tm.id DESC
                 LIMIT 8'
            );
            $stmtM->execute([$userId, $like, $like, $like]);
            $mRows = $stmtM->fetchAll();
            if (!empty($mRows)) {
                $items = array_map(static fn (array $r): array => [
                    'title' => (string) $r['title'],
                    'subtitle' => (string) $r['subject_name'] . ' · Kelas ' . (string) $r['class_name'],
                    'url' => '/guru/bahan-ajar/' . (int) $r['id'],
                    'badge' => (string) $r['status'],
                ], $mRows);
                $groups[] = ['group' => 'Bahan Ajar Saya', 'icon' => 'ri-book-open-line', 'items' => $items];
            }

            $stmtQ = $this->db->prepare(
                'SELECT qb.id, qb.question_text, qb.question_type, qb.subject_id, qb.classroom_id, qb.academic_year_id,
                        s.subject_name, COALESCE(c.class_name, \'-\') AS class_name
                 FROM question_bank qb
                 JOIN subjects s ON qb.subject_id = s.id AND s.is_deleted = 0
                 LEFT JOIN classrooms c ON qb.classroom_id = c.id AND c.is_deleted = 0
                 WHERE qb.teacher_id = ? AND qb.is_deleted = 0 AND (qb.question_text LIKE ? OR s.subject_name LIKE ?)
                 ORDER BY qb.id DESC
                 LIMIT 8'
            );
            $stmtQ->execute([$userId, $like, $like]);
            $qRows = $stmtQ->fetchAll();
            if (!empty($qRows)) {
                $items = [];
                foreach ($qRows as $r) {
                    $cId = (int) ($r['classroom_id'] ?? 0);
                    $ayId = (int) ($r['academic_year_id'] ?? $activeYearId);
                    $url = ($cId > 0 && $ayId > 0)
                        ? '/guru/bank-soal/subject/' . (int) $r['subject_id'] . '/class/' . $cId . '/ay/' . $ayId . '?q=' . urlencode($q)
                        : '/guru/bank-soal';
                    $items[] = [
                        'title' => mb_strimwidth((string) $r['question_text'], 0, 100, '…', 'UTF-8'),
                        'subtitle' => (string) $r['subject_name'] . ' · Kelas ' . (string) $r['class_name'],
                        'url' => $url,
                        'badge' => (string) $r['question_type'],
                    ];
                }
                $groups[] = ['group' => 'Bank Soal Saya', 'icon' => 'ri-database-2-line', 'items' => $items];
            }

            return $groups;
        }

        if ($role === 'Siswa' && $activeYearId > 0) {
            $stmtM = $this->db->prepare(
                "SELECT tm.id, tm.title, s.subject_name, u.full_name AS teacher_name
                 FROM teaching_materials tm
                 JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                 JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
                 JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                 JOIN users u ON ta.teacher_id = u.id AND u.is_deleted = 0
                 WHERE sc.student_id = ? AND sc.academic_year_id = ? AND tm.status = 'Publish'
                   AND (tm.title LIKE ? OR s.subject_name LIKE ? OR u.full_name LIKE ?)
                 ORDER BY tm.created_at DESC
                 LIMIT 8"
            );
            $stmtM->execute([$userId, $activeYearId, $like, $like, $like]);
            $mRows = $stmtM->fetchAll();
            if (!empty($mRows)) {
                $items = array_map(static fn (array $r): array => [
                    'title' => (string) $r['title'],
                    'subtitle' => (string) $r['subject_name'] . ' · Guru: ' . (string) $r['teacher_name'],
                    'url' => '/siswa/materi/' . (int) $r['id'],
                    'badge' => 'Materi',
                ], $mRows);
                $groups[] = ['group' => 'Materi Pembelajaran', 'icon' => 'ri-book-read-line', 'items' => $items];
            }

            $stmtA = $this->db->prepare(
                "SELECT a.id, a.title, a.category, a.start_time, s.subject_name
                 FROM assessments a
                 JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                 JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
                 JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                 WHERE sc.student_id = ? AND sc.academic_year_id = ? AND a.status = 'Publish'
                   AND (a.title LIKE ? OR s.subject_name LIKE ?)
                 ORDER BY a.start_time DESC
                 LIMIT 8"
            );
            $stmtA->execute([$userId, $activeYearId, $like, $like]);
            $aRows = $stmtA->fetchAll();
            if (!empty($aRows)) {
                $items = array_map(static fn (array $r): array => [
                    'title' => (string) $r['title'],
                    'subtitle' => (string) $r['subject_name'] . ' · Mulai ' . (string) $r['start_time'] . ' WIT',
                    'url' => '/siswa/assessment',
                    'badge' => (string) $r['category'],
                ], $aRows);
                $groups[] = ['group' => 'Asesmen Kelas', 'icon' => 'ri-clipboard-line', 'items' => $items];
            }
        }

        return $groups;
    }

    /**
     * Mengambil notifikasi kontekstual terbaru per role (dipanggil lazy via AJAX).
     *
     * @return array<int, array{title: string, subtitle: string, url: string, icon: string, tone: string}>
     */
    public function getNotificationsForRole(string $role, int $userId, int $activeYearId): array
    {
        $items = [];

        if ($role === 'SuperAdmin') {
            $stmt = $this->db->query(
                "SELECT al.action, al.created_at, COALESCE(u.full_name, 'Sistem') AS actor
                 FROM access_logs al
                 LEFT JOIN users u ON al.user_id = u.id
                 WHERE al.action LIKE 'EXAM_FORCE_SUBMIT:%'
                    OR al.action LIKE 'EXAM_VIOLATION:%'
                    OR LOWER(al.action) LIKE '%gagal%'
                    OR LOWER(al.action) LIKE '%hapus%'
                    OR LOWER(al.action) LIKE '%backup%'
                    OR LOWER(al.action) LIKE '%force logout%'
                 ORDER BY al.created_at DESC, al.id DESC
                 LIMIT 8"
            );
            foreach ($stmt->fetchAll() as $row) {
                $act = (string) $row['action'];
                $isDanger = str_starts_with($act, 'EXAM_FORCE_SUBMIT:') || stripos($act, 'gagal') !== false;
                $items[] = [
                    'title' => mb_strimwidth($act, 0, 90, '…', 'UTF-8'),
                    'subtitle' => (string) $row['actor'] . ' · ' . date('d/m H:i', strtotime((string) $row['created_at'])) . ' WIT',
                    'url' => '/administrator/logs',
                    'icon' => $isDanger ? 'ri-alarm-warning-line' : 'ri-shield-check-line',
                    'tone' => $isDanger ? 'rose' : 'amber',
                ];
            }
            return $items;
        }

        if ($role === 'Admin') {
            if ($activeYearId <= 0) {
                $items[] = [
                    'title' => 'Belum ada Tahun Ajaran / Semester aktif',
                    'subtitle' => 'Aktifkan satu semester agar rombel & ujian berjalan.',
                    'url' => '/admin/tahun-ajaran',
                    'icon' => 'ri-calendar-event-line',
                    'tone' => 'rose',
                ];
            } else {
                $unassigned = (int) $this->db->query(
                    "SELECT COUNT(*) FROM users u
                     WHERE u.role = 'Siswa' AND u.is_deleted = 0
                       AND NOT EXISTS (
                           SELECT 1 FROM student_classes sc
                           WHERE sc.student_id = u.id AND sc.academic_year_id = {$activeYearId}
                       )"
                )->fetchColumn();
                if ($unassigned > 0) {
                    $items[] = [
                        'title' => "{$unassigned} siswa belum masuk Rombel semester aktif",
                        'subtitle' => 'Masukkan ke kelas agar dapat mengakses materi & ujian.',
                        'url' => '/admin/rombel-siswa',
                        'icon' => 'ri-group-3-line',
                        'tone' => 'amber',
                    ];
                }
            }

            $stmtRpp = $this->db->query(
                'SELECT lp.created_at, s.subject_name
                 FROM lesson_plans lp
                 JOIN subjects s ON lp.subject_id = s.id AND s.is_deleted = 0
                 ORDER BY lp.created_at DESC, lp.id DESC
                 LIMIT 4'
            );
            foreach ($stmtRpp->fetchAll() as $r) {
                $items[] = [
                    'title' => 'RPP terbaru: ' . (string) $r['subject_name'],
                    'subtitle' => 'Diunggah ' . date('d/m H:i', strtotime((string) $r['created_at'])) . ' WIT',
                    'url' => '/admin/kurikulum-rpp',
                    'icon' => 'ri-file-text-line',
                    'tone' => 'blue',
                ];
            }
            return array_slice($items, 0, 8);
        }

        if ($role === 'Guru') {
            // 1. Asesmen sedang berlangsung atau hari ini
            $stmtLive = $this->db->prepare(
                "SELECT a.id, a.title, a.start_time, c.class_name,
                        (NOW() >= a.start_time AND NOW() <= DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL 5 MINUTE)) AS is_live
                 FROM assessments a
                 JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                 JOIN classrooms c ON ta.classroom_id = c.id AND c.is_deleted = 0
                 WHERE ta.teacher_id = ? AND a.status = 'Publish'
                   AND (DATE(a.start_time) = CURDATE() OR (NOW() >= a.start_time AND NOW() <= DATE_ADD(DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE), INTERVAL 5 MINUTE)))
                 ORDER BY is_live DESC, a.start_time ASC
                 LIMIT 3"
            );
            $stmtLive->execute([$userId]);
            foreach ($stmtLive->fetchAll() as $r) {
                $live = !empty($r['is_live']);
                $items[] = [
                    'title' => ($live ? 'Sedang Berlangsung: ' : 'Jadwal Hari Ini: ') . (string) $r['title'],
                    'subtitle' => 'Kelas ' . (string) $r['class_name'] . ' · ' . date('H:i', strtotime((string) $r['start_time'])) . ' WIT',
                    'url' => '/guru/monitoring-ujian/' . (int) $r['id'],
                    'icon' => 'ri-radar-line',
                    'tone' => $live ? 'emerald' : 'blue',
                ];
            }

            // 2. Antrean koreksi manual
            $stmtPending = $this->db->prepare(
                "SELECT COUNT(*)
                 FROM assessment_submissions sub
                 JOIN assessments a ON sub.assessment_id = a.id
                 JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                 JOIN users u ON sub.student_id = u.id AND u.is_deleted = 0
                 WHERE ta.teacher_id = ? AND a.category <> 'Pilihan Ganda' AND sub.status = 'Selesai'"
            );
            $stmtPending->execute([$userId]);
            $pendingCount = (int) $stmtPending->fetchColumn();
            if ($pendingCount > 0) {
                $items[] = [
                    'title' => "{$pendingCount} jawaban menunggu Koreksi Manual",
                    'subtitle' => 'Klik untuk memberi skor Esai/Portofolio/Proyek.',
                    'url' => '/guru/koreksi-manual',
                    'icon' => 'ri-edit-box-line',
                    'tone' => 'amber',
                ];
            }

            // 3. Komentar diskusi siswa terbaru
            $stmtDisc = $this->db->prepare(
                "SELECT md.material_id, md.comment, md.created_at, u.full_name, tm.title AS material_title
                 FROM material_discussions md
                 JOIN teaching_materials tm ON md.material_id = tm.id
                 JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                 JOIN users u ON md.user_id = u.id AND u.is_deleted = 0
                 WHERE ta.teacher_id = ? AND md.user_id <> ?
                 ORDER BY md.created_at DESC, md.id DESC
                 LIMIT 4"
            );
            $stmtDisc->execute([$userId, $userId]);
            foreach ($stmtDisc->fetchAll() as $r) {
                $items[] = [
                    'title' => (string) $r['full_name'] . ' berkomentar di ' . (string) $r['material_title'],
                    'subtitle' => mb_strimwidth((string) $r['comment'], 0, 65, '…', 'UTF-8') . ' · ' . date('d/m H:i', strtotime((string) $r['created_at'])),
                    'url' => '/guru/bahan-ajar/' . (int) $r['material_id'] . '#diskusi',
                    'icon' => 'ri-chat-3-line',
                    'tone' => 'indigo',
                ];
            }

            return array_slice($items, 0, 8);
        }

        if ($role === 'Siswa' && $activeYearId > 0) {
            // 1. Ujian sedang berlangsung / akan datang
            $stmtExam = $this->db->prepare(
                "SELECT a.id, a.title, a.start_time, s.subject_name,
                        (NOW() >= a.start_time AND NOW() <= DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE)) AS is_open
                 FROM assessments a
                 JOIN teacher_assignments ta ON a.teacher_assignment_id = ta.id
                 JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
                 JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                 LEFT JOIN assessment_submissions sub ON sub.assessment_id = a.id AND sub.student_id = sc.student_id
                 WHERE sc.student_id = ? AND sc.academic_year_id = ? AND a.status = 'Publish'
                   AND NOW() <= DATE_ADD(a.start_time, INTERVAL a.duration_minutes MINUTE)
                   AND (sub.status IS NULL OR sub.status IN ('Belum Dikerjakan', 'Sedang Mengerjakan'))
                 ORDER BY is_open DESC, a.start_time ASC
                 LIMIT 4"
            );
            $stmtExam->execute([$userId, $activeYearId]);
            foreach ($stmtExam->fetchAll() as $r) {
                $open = !empty($r['is_open']);
                $items[] = [
                    'title' => ($open ? 'Ujian Sedang Dibuka: ' : 'Ujian Terjadwal: ') . (string) $r['title'],
                    'subtitle' => (string) $r['subject_name'] . ' · Mulai ' . date('d/m H:i', strtotime((string) $r['start_time'])) . ' WIT',
                    'url' => '/siswa/assessment',
                    'icon' => 'ri-clipboard-line',
                    'tone' => $open ? 'emerald' : 'blue',
                ];
            }

            // 2. Materi pembelajaran baru yang belum dibaca siswa
            $stmtMat = $this->db->prepare(
                "SELECT tm.id, tm.title, tm.created_at, s.subject_name
                 FROM teaching_materials tm
                 JOIN teacher_assignments ta ON tm.teacher_assignment_id = ta.id
                 JOIN student_classes sc ON sc.classroom_id = ta.classroom_id AND sc.academic_year_id = ta.academic_year_id
                 JOIN subjects s ON ta.subject_id = s.id AND s.is_deleted = 0
                 WHERE sc.student_id = ? AND sc.academic_year_id = ? AND tm.status = 'Publish'
                   AND NOT EXISTS (SELECT 1 FROM material_views mv WHERE mv.material_id = tm.id AND mv.student_id = ?)
                 ORDER BY tm.created_at DESC, tm.id DESC
                 LIMIT 4"
            );
            $stmtMat->execute([$userId, $activeYearId, $userId]);
            foreach ($stmtMat->fetchAll() as $r) {
                $items[] = [
                    'title' => 'Materi Baru: ' . (string) $r['title'],
                    'subtitle' => (string) $r['subject_name'] . ' · ' . date('d/m H:i', strtotime((string) $r['created_at'])) . ' WIT',
                    'url' => '/siswa/materi/' . (int) $r['id'],
                    'icon' => 'ri-book-read-line',
                    'tone' => 'indigo',
                ];
            }

            return array_slice($items, 0, 8);
        }

        return $items;
    }
}
