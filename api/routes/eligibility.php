<?php
/*
 * Module 2: Industrial Training Eligibility
 * Dibuat oleh: Rayzell Ryven Chau (BI24110272)
 *
 * Student tick course yang dah siap dan isi credit hour. Transcript pula diupload di Module 5.
 */
if (!isset($resource)) { http_response_code(403); exit; }
if ($resource !== 'eligibility') return;
$userId = requireLogin();

/* GET: student tengok eligibility dorang. Senarai course, credit hour, transcript dan keputusan layak ke tak */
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
    // Tukar 0/1 jadi true/false supaya senang frontend guna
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
    // Kalau student belum isi credit hour, hantar null (bukan 0)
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

/* PUT: Bahagian ini untuk student isi eligibility dorang (tick course yang dah siap dan isi credit hour).
   Perlu sampai minimum baru boleh proceed ke placement. Syarat layak ada dalam function isEligible() di api.php */
if ($method === 'PUT') {
    $ids = $input['completed'] ?? [];
    if (!is_array($ids)) {
        apiResponse(false, "Invalid data", null, 400);
    }

    // Credit hour mesti nombor bulat antara 0 sampai 200
    $credits = filter_var(
        $input['credit_hours'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 200]]
    );
    if ($credits === false) {
        apiResponse(false, "Credit hours must be a whole number between 0 and 200", null, 400);
    }

    // Buang ID yang sama dan ID course yang tak wujud (jangan percaya data dari frontend)
    $ids   = array_values(array_unique(array_map('intval', $ids)));
    $valid = $pdo->query("SELECT id FROM courses")->fetchAll(PDO::FETCH_COLUMN);
    $ids   = array_values(array_intersect($ids, $valid));

    // Guna transaction: padam yang lama dan masukkan yang baru sekali gus. Kalau gagal, semua dibatalkan
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM student_courses WHERE user_id = ?")->execute([$userId]);
    $ins = $pdo->prepare("INSERT INTO student_courses (user_id, course_id, completed) VALUES (?, ?, 1)");
    foreach ($ids as $cid) { $ins->execute([$userId, $cid]); }
    $pdo->prepare("UPDATE users SET credit_hours_passed = ? WHERE id = ?")->execute([$credits, $userId]);
    $pdo->commit();

    apiResponse(true, "Eligibility details saved");
}
