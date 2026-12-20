// Matrix Number : BI24110272
// Name : Rayzell Ryven Chau
// Individual Assignment 1
// Semester 1 - 2026/2027
// KK34703 Web Engineering

<?php
if (!isset($resource)) { http_response_code(403); exit; }
if ($resource !== 'eligibility') return;
$userId = requireLogin();

/* GET: checklist + credits + transcript + eligibility result */
if ($method === 'GET') {
    $stmt = $pdo->prepare(
        "SELECT c.id, c.code, c.name, c.credit_hours,
                COALESCE(sc.completed, 0) AS completed
         FROM courses c
         LEFT JOIN student_courses sc ON sc.course_id = c.id AND sc.user_id = ?
         ORDER BY c.code"
    );
    $stmt->execute([$userId]);
    $courses = $stmt->fetchAll();
    foreach ($courses as &$c) { $c['completed'] = (bool)$c['completed']; }
    unset($c);

    $stmt = $pdo->prepare(
        "SELECT id, original_name, uploaded_at FROM documents
         WHERE user_id = ? AND doc_type = 'transcript' ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$userId]);
    $transcript = $stmt->fetch() ?: null;

    $stmt = $pdo->prepare("SELECT credit_hours_passed FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $credits = $stmt->fetchColumn();
    $credits = ($credits === false || $credits === null) ? null : (int)$credits;

    apiResponse(true, "Eligibility retrieved", [
        "courses"          => $courses,
        "total"            => count($courses),
        "done"             => count(array_filter($courses, fn($c) => $c['completed'])),
        "credit_hours"     => $credits,
        "min_credit_hours" => MIN_CREDIT_HOURS,
        "transcript"       => $transcript,
        "eligible"         => isEligible($pdo, $userId)
    ]);
}

/* PUT: save ticked courses and credit hours passed */
if ($method === 'PUT') {
    $ids = $input['completed'] ?? [];
    if (!is_array($ids)) {
        apiResponse(false, "Invalid data", null, 400);
    }

    $credits = filter_var(
        $input['credit_hours'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 200]]
    );
    if ($credits === false) {
        apiResponse(false, "Credit hours must be a whole number between 0 and 200", null, 400);
    }

    $ids   = array_values(array_unique(array_map('intval', $ids)));
    $valid = $pdo->query("SELECT id FROM courses")->fetchAll(PDO::FETCH_COLUMN);
    $ids   = array_values(array_intersect($ids, $valid));

    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM student_courses WHERE user_id = ?")->execute([$userId]);
    $ins = $pdo->prepare("INSERT INTO student_courses (user_id, course_id, completed) VALUES (?, ?, 1)");
    foreach ($ids as $cid) { $ins->execute([$userId, $cid]); }
    $pdo->prepare("UPDATE users SET credit_hours_passed = ? WHERE id = ?")->execute([$credits, $userId]);
    $pdo->commit();

    apiResponse(true, "Eligibility details saved");
}