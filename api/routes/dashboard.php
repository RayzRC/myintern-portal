<?php
if (!isset($resource)) { http_response_code(403); exit; }
if ($resource !== 'dashboard') return;          // mesti letak sebelum requireRole

/*
 * Module 8: Student Dashboard & Progress Monitoring
 * Dibuat oleh: Nur Aaina Ruhana Binti Razame (BI24110328)
 *
 * Kumpul semua maklumat student (eligibility, placement, dokumen, logbook dan komen)
 * dalam satu response untuk dashboard. GET /api/dashboard
 */
if ($method !== 'GET') {
    apiResponse(false, "Method not allowed", null, 405);
}
$userId = requireRole('student');   // id user sentiasa dari session, bukan dari frontend

// Semak table wujud ke tak, supaya dashboard tak crash kalau module lain belum install
function tableExists(PDO $pdo, string $table): bool {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $stmt->execute([$table]);
    return (int) $stmt->fetchColumn() > 0;
}

// Sama macam atas, tapi untuk column
function columnExists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

// 1. Maklumat student dan berapa course yang dah siap
$hasCreditCol = columnExists($pdo, 'users', 'credit_hours_passed');
$creditSelect = $hasCreditCol ? 'u.credit_hours_passed' : '0 AS credit_hours_passed';

if (tableExists($pdo, 'student_courses')) {
    $stmt = $pdo->prepare(
        "SELECT u.id, u.matric_no, u.full_name, u.email, u.phone, u.programme, u.semester, u.role, {$creditSelect},
                COUNT(sc.course_id) AS completed_courses
         FROM users u
         LEFT JOIN student_courses sc ON sc.user_id = u.id AND sc.completed = 1
         WHERE u.id = ?
         GROUP BY u.id"
    );
} else {
    $stmt = $pdo->prepare(
        "SELECT u.id, u.matric_no, u.full_name, u.email, u.phone, u.programme, u.semester, u.role, {$creditSelect},
                0 AS completed_courses
         FROM users u
         WHERE u.id = ?"
    );
}
$stmt->execute([$userId]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    apiResponse(false, "Student record not found", null, 404);
}

$totalCourses = tableExists($pdo, 'courses')
    ? (int) $pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn()
    : 0;

// 2. Placement dan syarikat
$placement = null;
if (tableExists($pdo, 'placements') && tableExists($pdo, 'companies')) {
    $stmt = $pdo->prepare(
        'SELECT p.id, p.position, p.start_date, p.end_date, p.status, p.offer_letter_id, p.created_at,
                c.company_name, c.company_nature, c.training_area, c.location
         FROM placements p
         INNER JOIN companies c ON c.id = p.company_id
         WHERE p.user_id = ?
         LIMIT 1'
    );
    $stmt->execute([$userId]);
    $placement = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// 3. Dokumen yang dah diupload
$documents = [];
if (tableExists($pdo, 'documents')) {
    $hasDocStatus = columnExists($pdo, 'documents', 'status');
    $docCols = $hasDocStatus
        ? 'id, doc_type, original_name, stored_name, status, uploaded_at'
        : 'id, doc_type, original_name, stored_name, uploaded_at';

    $stmt = $pdo->prepare(
        "SELECT {$docCols}
         FROM documents
         WHERE user_id = ?
         ORDER BY uploaded_at DESC"
    );
    $stmt->execute([$userId]);
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$docTypes       = array_column($documents, 'doc_type');
$hasTranscript  = in_array('transcript', $docTypes, true);
$hasOfferLetter = in_array('offer_letter', $docTypes, true);

// 4. Supervisor yang assigned dan komen dari supervisor (dari module7.sql)
$assignment = null;
$feedback   = [];
if (tableExists($pdo, 'supervisor_assignments') && tableExists($pdo, 'supervisor_feedback')) {
    $stmt = $pdo->prepare(
        'SELECT sa.id, sa.assigned_at,
                u.full_name AS supervisor_name, u.role AS supervisor_role
         FROM supervisor_assignments sa
         LEFT JOIN users u ON u.id = sa.supervisor_id
         WHERE sa.student_id = ?
         ORDER BY sa.id DESC
         LIMIT 1'
    );
    $stmt->execute([$userId]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    $stmt = $pdo->prepare(
        'SELECT sf.id, sf.category, sf.logbook_id, sf.comment AS comments, sf.created_at,
                sa.id AS assignment_id, u.full_name AS supervisor_name
         FROM supervisor_feedback sf
         LEFT JOIN supervisor_assignments sa ON sa.student_id = sf.student_id
         LEFT JOIN users u ON u.id = sf.supervisor_id
         WHERE sf.student_id = ?
         GROUP BY sf.id
         ORDER BY sf.created_at DESC'
    );
    $stmt->execute([$userId]);
    $feedback = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 5. Semak eligibility dan kira progress (semua dari data dalam database)
$creditHours = (int) ($student['credit_hours_passed'] ?? 0);
$eligible    = isEligible($pdo, $userId);   // same rule as the Eligibility module

// Readiness progress: 4 benda (layak, transcript, offer letter, placement approved), setiap satu 25%
$checks = 0;
if ($eligible) $checks++;
if ($hasTranscript) $checks++;
if ($hasOfferLetter) $checks++;
if ($placement !== null && $placement['status'] === 'Approved') $checks++;

// Senarai benda yang student masih kena buat (keluar dalam kotak Pending Actions)
$pendingActions = [];
if (!$eligible) {
    $pendingActions[] = ['id' => 'credits', 'label' => 'Complete required credit hours for eligibility', 'route' => '#eligibility'];
}
if (!$hasTranscript) {
    $pendingActions[] = ['id' => 'transcript', 'label' => 'Upload academic transcript', 'route' => '#documents'];
}
if (!$hasOfferLetter) {
    $pendingActions[] = ['id' => 'offer', 'label' => 'Upload offer letter', 'route' => '#documents'];
}
if (!$placement) {
    $pendingActions[] = ['id' => 'placement', 'label' => 'Submit internship placement application', 'route' => '#placement'];
} elseif ($placement['status'] !== 'Approved') {
    $nextStep = [
        'Submitted'       => 'Placement is waiting for the academic supervisor',
        'Recommended'     => 'Placement is waiting for coordinator approval',
        'Not Recommended' => 'Company was not recommended — update your placement',
        'Rejected'        => 'Placement was rejected — update and submit it again',
    ];
    $pendingActions[] = [
        'id'    => 'placement-approval',
        'label' => $nextStep[$placement['status']] ?? 'Placement is ' . $placement['status'],
        'route' => '#placement',
    ];
}

// 6. Progress logbook (berapa minggu dah submit daripada jumlah minggu latihan)
$logEntries = 0; $logSubmitted = 0; $logDrafts = 0;
if (tableExists($pdo, 'logbooks')) {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) AS entries,
                COALESCE(SUM(status <> 'Draft'), 0) AS submitted,
                COALESCE(SUM(status = 'Draft'), 0)  AS drafts
         FROM logbooks WHERE user_id = ?"
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $logEntries   = (int) $row['entries'];
    $logSubmitted = (int) $row['submitted'];
    $logDrafts    = (int) $row['drafts'];
}
$logTotalWeeks = 0;
if ($placement && !empty($placement['start_date']) && !empty($placement['end_date'])) {
    $days = (strtotime($placement['end_date']) - strtotime($placement['start_date'])) / 86400 + 1;
    $logTotalWeeks = max(1, (int) ceil($days / 7));
}
if ($logDrafts > 0) {
    $pendingActions[] = [
        'id'    => 'logbook-drafts',
        'label' => "You have {$logDrafts} logbook " . ($logDrafts === 1 ? 'entry' : 'entries') . ' still in Draft — submit for review',
        'route' => '#logbook',
    ];
}

// Deadline: setakat ni tarikh tamat placement ja
$deadlines = [];
if ($placement && !empty($placement['end_date'])) {
    $deadlines[] = [
        'id'       => 'placement-end',
        'title'    => 'Placement End Date — ' . $placement['company_name'],
        'due_date' => $placement['end_date'],
    ];
}

// Hantar semua data ke frontend
apiResponse(true, "Dashboard retrieved", [
    'student'         => $student,
    'assignment'      => $assignment,
    'placement'       => $placement,
    'documents'       => $documents,
    'feedback'        => $feedback,
    'deadlines'       => $deadlines,
    'pending_actions' => $pendingActions,
    'metrics' => [
        'eligibility_status'  => $eligible ? 'Eligible' : 'Not Eligible',
        'credit_hours_passed' => $creditHours,
        'completed_courses'   => (int) $student['completed_courses'],
        'total_courses'       => $totalCourses,
        'documents_count'     => count($documents),
        'has_transcript'      => $hasTranscript,
        'has_offer_letter'    => $hasOfferLetter,
        'placement_status'    => $placement['status'] ?? 'Not Submitted',
        'feedback_count'      => count($feedback),
        'logbook_submitted'   => $logSubmitted,
        'logbook_total_weeks' => $logTotalWeeks,
        'completion_pct'      => (int) round(($checks / 4) * 100),
    ],
]);
