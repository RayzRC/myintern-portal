<?php
// Module 6: Weekly Logbook
if (!isset($resource)) { http_response_code(403); exit; }
if ($resource !== 'logbook') return;

$userId = requireRole('student');
$id     = (int)($action ?? 0);          // /api/logbook/{id}
$sub    = $segments[2] ?? null;         // /api/logbook/{id}/submit

/* GET: list my own entries */
if ($method === 'GET' && !$id) {
    $stmt = $pdo->prepare("SELECT * FROM logbooks WHERE user_id = ? ORDER BY week_no");
    $stmt->execute([$userId]);
    apiResponse(true, "Logbook retrieved", $stmt->fetchAll());
}

/* For an existing entry: it must be mine and still a Draft */
if ($id) {
    $stmt = $pdo->prepare("SELECT status FROM logbooks WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $userId]);
    $status = $stmt->fetchColumn();

    if ($status === false)  apiResponse(false, "Entry not found", null, 404);
    if ($status !== 'Draft') apiResponse(false, "A submitted entry cannot be changed", null, 409);
}

/* POST /api/logbook/{id}/submit */
if ($method === 'POST' && $id && $sub === 'submit') {
    $stmt = $pdo->prepare(
        "UPDATE logbooks SET status = 'Submitted', submitted_at = NOW() WHERE id = ? AND user_id = ?"
    );
    $stmt->execute([$id, $userId]);
    apiResponse(true, "Entry submitted");
}

/* POST = new draft, PUT = edit draft */
if (($method === 'POST' && !$id) || ($method === 'PUT' && $id)) {
    $week       = (int)($input['week_no'] ?? 0);
    $start      = trim($input['start_date'] ?? '');
    $end        = trim($input['end_date'] ?? '');
    $activities = trim($input['activities'] ?? '');
    $outcomes   = trim($input['learning_outcomes'] ?? '');
    $challenges = trim($input['challenges'] ?? '');   // optional

    $isDate = function (string $d): bool {
        $dt = DateTime::createFromFormat('Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d;
    };

    $errors = [];
    if ($week < 1 || $week > 52)  $errors[] = "Week number must be between 1 and 52";
    if (!$isDate($start))         $errors[] = "Start date is invalid";
    if (!$isDate($end))           $errors[] = "End date is invalid";
    if ($isDate($start) && $isDate($end) && $end < $start) {
        $errors[] = "End date cannot be before the start date";
    }
    if ($activities === '')       $errors[] = "Activities are required";
    if ($outcomes === '')         $errors[] = "Learning outcomes are required";

    // Same week twice is not allowed ($id is 0 for a new entry)
    $stmt = $pdo->prepare("SELECT id FROM logbooks WHERE user_id = ? AND week_no = ? AND id <> ?");
    $stmt->execute([$userId, $week, $id]);
    if ($stmt->fetch())           $errors[] = "You already have an entry for this week";

    if ($errors) apiResponse(false, "Validation failed", $errors, 400);

    $values = [$week, $start, $end, $activities, $outcomes, $challenges];

    if ($method === 'POST') {
        $stmt = $pdo->prepare(
            "INSERT INTO logbooks (week_no, start_date, end_date, activities, learning_outcomes, challenges, user_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([...$values, $userId]);
        apiResponse(true, "Draft saved", ["id" => $pdo->lastInsertId()], 201);
    }

    $stmt = $pdo->prepare(
        "UPDATE logbooks SET week_no = ?, start_date = ?, end_date = ?, activities = ?,
         learning_outcomes = ?, challenges = ? WHERE id = ? AND user_id = ?"
    );
    $stmt->execute([...$values, $id, $userId]);
    apiResponse(true, "Draft updated");
}
