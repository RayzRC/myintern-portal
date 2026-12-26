<?php
/*
 * Module 7: Supervisor Review & Feedback
 * Dibuat oleh: Grace Ho Li Jing (BI24110357)
 *
 * Academic supervisor tengok student yang assigned, semak logbook dan bagi komen.
 * Student pula boleh baca komen tu (my-feedback).
 */
if (!isset($resource)) { http_response_code(403); exit; }
if ($resource !== 'review') return;          // mesti letak sebelum requireRole
/* GET /review/my-feedback: student baca komen supervisor tentang dia */
if ($method === 'GET' && $action === 'my-feedback') {
    $studentId = requireRole('student');
    $stmt = $pdo->prepare(
        "SELECT f.id, f.category, f.comment, f.created_at, l.week_no, u.full_name AS supervisor_name
         FROM supervisor_feedback f
         JOIN users u ON u.id = f.supervisor_id
         LEFT JOIN logbooks l ON l.id = f.logbook_id
         WHERE f.student_id = ?
         ORDER BY f.id DESC"
    );
    $stmt->execute([$studentId]);
    apiResponse(true, "Feedback retrieved", $stmt->fetchAll());
}

// Bahagian bawah ni untuk academic supervisor ja (student dah return di atas)
$supervisorId = requireRole('academic_supervisor');

// Ambil data student, tapi cuma kalau student tu memang assigned kepada supervisor ni. Kalau tak, 404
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

/* GET dan POST /review/students/{id}/comments: tengok dan tambah komen untuk student */
if ($action === 'students' && ($segments[3] ?? '') === 'comments') {
    $studentId = (int)$segments[2];
    // Check dulu student ni memang di bawah supervisor ni
    assignedStudent($pdo, $supervisorId, $studentId);

    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            "SELECT f.id, f.category, f.comment, f.created_at, l.week_no
             FROM supervisor_feedback f
             LEFT JOIN logbooks l ON l.id = f.logbook_id
             WHERE f.student_id = ?
             ORDER BY f.id DESC"
        );
        $stmt->execute([$studentId]);
        apiResponse(true, "Comments retrieved", $stmt->fetchAll());
    }

    if ($method === 'POST') {
        // Komen mesti ada kategori. Kalau kategori "logbook", kena pilih minggu logbook sekali
        $category  = $input['category'] ?? '';
        $comment   = trim($input['comment'] ?? '');
        $logbookId = null;

        if (!in_array($category, ['general', 'eligibility', 'company', 'placement', 'logbook'], true)) {
            apiResponse(false, "Please choose what the comment is about", null, 400);
        }
        if ($comment === '' || mb_strlen($comment) > 2000) {
            apiResponse(false, "Comment must be 1 to 2000 characters", null, 400);
        }
        // Cuma logbook yang dah submit boleh dikomen (Draft tu private)
        if ($category === 'logbook') {
            $logbookId = (int)($input['logbook_id'] ?? 0);
            $stmt = $pdo->prepare(
                "SELECT id FROM logbooks WHERE id = ? AND user_id = ? AND status <> 'Draft'"
            );
            $stmt->execute([$logbookId, $studentId]);
            if (!$stmt->fetch()) apiResponse(false, "Please choose a logbook week", null, 400);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO supervisor_feedback (supervisor_id, student_id, category, logbook_id, comment)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$supervisorId, $studentId, $category, $logbookId, $comment]);
        apiResponse(true, "Comment added", null, 201);
    }
}

/* PUT /review/logbooks/{id}/status: tukar status logbook jadi Reviewed atau Approved */
if ($method === 'PUT' && $action === 'logbooks' && ($segments[3] ?? '') === 'status') {
    $logbookId = (int)$segments[2];
    $status    = $input['status'] ?? '';
    if (!in_array($status, ['Reviewed', 'Approved'], true)) {
        apiResponse(false, "Invalid status", null, 400);
    }

    $stmt = $pdo->prepare(
        "SELECT l.status FROM logbooks l
         JOIN supervisor_assignments a ON a.student_id = l.user_id
         WHERE l.id = ? AND a.supervisor_id = ?"
    );
    $stmt->execute([$logbookId, $supervisorId]);
    $current = $stmt->fetchColumn();
    if ($current === false) apiResponse(false, "Entry not found", null, 404);

    // Aliran status: Submitted -> Reviewed -> Approved (boleh terus ke Approved)
    $allowed = $status === 'Reviewed' ? ['Submitted'] : ['Submitted', 'Reviewed'];
    if (!in_array($current, $allowed, true)) {
        apiResponse(false, "This entry cannot be changed to " . $status, null, 409);
    }

    $pdo->prepare("UPDATE logbooks SET status = ? WHERE id = ?")->execute([$status, $logbookId]);
    apiResponse(true, "Entry updated");
}

/* GET /review/students/{id}: semua maklumat student (eligibility, placement, syarikat dan logbook) untuk supervisor semak */
if ($method === 'GET' && $action === 'students' && isset($segments[2])) {
    $studentId = (int)$segments[2];
    $student   = assignedStudent($pdo, $supervisorId, $studentId);

    // Cari course yang student belum siap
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
        "SELECT p.id, p.position, p.start_date, p.end_date, p.status,
                c.company_name, c.company_nature, c.training_area, c.location, c.core_business
         FROM placements p
         JOIN companies c ON c.id = p.company_id
         WHERE p.user_id = ?"
    );
    $stmt->execute([$studentId]);
    $placement = $stmt->fetch() ?: null;

    // Draft tak ditunjuk kepada supervisor, sebab masih private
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

/* GET /review/students: senarai student yang assigned kepada supervisor ni ja */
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
