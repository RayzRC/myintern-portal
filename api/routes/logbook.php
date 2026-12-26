<?php
/*
 * Module 6: Weekly Logbook
 * Dibuat oleh: Emmanuel Andreas William (BI24110189)
 *
 * Student tulis aktiviti, pembelajaran dan cabaran setiap minggu.
 * Status logbook: Draft -> Submitted -> Reviewed -> Approved.
 */
if (!isset($resource)) { http_response_code(403); exit; }
if ($resource !== 'logbook') return;

$userId = requireRole('student');
$id     = (int)($action ?? 0);          // id entry, dari URL /api/logbook/{id}
$sub    = $segments[2] ?? null;         // "submit" kalau URL /api/logbook/{id}/submit

/* GET: senarai entry logbook student sendiri */
if ($method === 'GET' && !$id) {
    $stmt = $pdo->prepare("SELECT * FROM logbooks WHERE user_id = ? ORDER BY week_no");
    $stmt->execute([$userId]);
    apiResponse(true, "Logbook retrieved", $stmt->fetchAll());
}

/* Kalau edit atau submit entry lama: mesti entry sendiri dan masih Draft ja */
if ($id) {
    $stmt = $pdo->prepare("SELECT status FROM logbooks WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $userId]);
    $status = $stmt->fetchColumn();

    if ($status === false)   apiResponse(false, "Entry not found", null, 404);
    if ($status !== 'Draft') apiResponse(false, "A submitted entry cannot be changed", null, 409);
}

/* POST /api/logbook/{id}/submit: hantar entry untuk supervisor semak (lepas ni tak boleh edit) */
if ($method === 'POST' && $id && $sub === 'submit') {
    $stmt = $pdo->prepare(
        "UPDATE logbooks SET status = 'Submitted', submitted_at = NOW() WHERE id = ? AND user_id = ?"
    );
    $stmt->execute([$id, $userId]);
    apiResponse(true, "Entry submitted");
}

/* POST = simpan draft baru, PUT = edit draft */
if (($method === 'POST' && !$id) || ($method === 'PUT' && $id)) {
    $week       = (int)($input['week_no'] ?? 0);
    $start      = trim($input['start_date'] ?? '');
    $end        = trim($input['end_date'] ?? '');
    $activities = trim($input['activities'] ?? '');
    $outcomes   = trim($input['learning_outcomes'] ?? '');
    $challenges = trim($input['challenges'] ?? '');   // tak wajib isi

    // Function kecil untuk check tarikh valid
    $isDate = function (string $d): bool {
        $dt = DateTime::createFromFormat('Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d;
    };

    // Check input satu-satu, kumpul error dalam array
    $errors = [];
    if ($week < 1 || $week > 52)  $errors[] = "Week number must be between 1 and 52";
    if (!$isDate($start))         $errors[] = "Start date is invalid";
    if (!$isDate($end))           $errors[] = "End date is invalid";
    if ($isDate($start) && $isDate($end) && $end < $start) {
        $errors[] = "End date cannot be before the start date";
    }
    if ($activities === '')       $errors[] = "Activities are required";
    if ($outcomes === '')         $errors[] = "Learning outcomes are required";

    // Satu minggu cuma boleh ada satu entry ($id = 0 kalau entry baru)
    $stmt = $pdo->prepare("SELECT id FROM logbooks WHERE user_id = ? AND week_no = ? AND id <> ?");
    $stmt->execute([$userId, $week, $id]);
    if ($stmt->fetch())           $errors[] = "You already have an entry for this week";

    if ($errors) apiResponse(false, "Validation failed", $errors, 400);

    // Nilai yang sama untuk INSERT dan UPDATE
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
