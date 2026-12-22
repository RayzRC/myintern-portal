<?php
if (!isset($resource)) { http_response_code(403); exit; }
if ($resource !== 'review') return;          // must come before requireRole
$supervisorId = requireRole('academic_supervisor');

// Returns the student, but only if they are assigned to this supervisor
function assignedStudent(PDO $pdo, int $supervisorId, int $studentId): array {
    $stmt = $pdo->prepare(
        "SELECT u.id, u.matric_no, u.full_name, u.email, u.phone, u.programme,
                u.semester, u.credit_hours_passed
         FROM supervisor_assignments a
         JOIN users u ON u.id = a.student_id
         WHERE a.supervisor_id = ? AND a.student_id = ?"
    );
    $stmt->execute([$supervisorId, $studentId]);
    $student = $stmt->fetch();
    if (!$student) apiResponse(false, "Student not found", null, 404);
    return $student;
}

/* GET /review/students/{id}: eligibility, placement, company and logbook */
if ($method === 'GET' && $action === 'students' && isset($segments[2])) {
    $studentId = (int)$segments[2];
    $student   = assignedStudent($pdo, $supervisorId, $studentId);

    $total = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT c.code, c.name
         FROM courses c
         LEFT JOIN student_courses sc ON sc.course_id = c.id AND sc.user_id = ?
         WHERE COALESCE(sc.completed, 0) = 0
         ORDER BY c.code"
    );
    $stmt->execute([$studentId]);
    $missing = $stmt->fetchAll();

    $doc = $pdo->prepare(
        "SELECT id, original_name FROM documents
         WHERE user_id = ? AND doc_type = ? ORDER BY id DESC LIMIT 1"
    );
    $doc->execute([$studentId, 'transcript']);
    $transcript = $doc->fetch() ?: null;
    $doc->execute([$studentId, 'offer_letter']);
    $offer = $doc->fetch() ?: null;

    $stmt = $pdo->prepare(
        "SELECT p.position, p.start_date, p.end_date, p.status,
                c.company_name, c.company_nature, c.training_area, c.location, c.core_business
         FROM placements p
         JOIN companies c ON c.id = p.company_id
         WHERE p.user_id = ?"
    );
    $stmt->execute([$studentId]);
    $placement = $stmt->fetch() ?: null;

    // Drafts are private to the student
    $stmt = $pdo->prepare(
        "SELECT id, week_no, start_date, end_date, activities, learning_outcomes, challenges, status
         FROM logbooks
         WHERE user_id = ? AND status <> 'Draft'
         ORDER BY week_no"
    );
    $stmt->execute([$studentId]);
    $logbooks = $stmt->fetchAll();

    apiResponse(true, "Student retrieved", [
        "student"      => $student,
        "eligible"     => isEligible($pdo, $studentId),
        "total"        => $total,
        "done"         => $total - count($missing),
        "missing"      => $missing,
        "transcript"   => $transcript,
        "offer_letter" => $offer,
        "placement"    => $placement,
        "logbooks"     => $logbooks
    ]);
}

/* GET /review/students: only the students assigned to me */
if ($method === 'GET' && $action === 'students') {
    $stmt = $pdo->prepare(
        "SELECT u.id, u.matric_no, u.full_name, u.programme, u.semester
         FROM supervisor_assignments a
         JOIN users u ON u.id = a.student_id
         WHERE a.supervisor_id = ?
         ORDER BY u.full_name"
    );
    $stmt->execute([$supervisorId]);
    apiResponse(true, "Students retrieved", $stmt->fetchAll());
}