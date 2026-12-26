<?php
/*
 * Module 4: Industrial Training Placement
 * Dibuat oleh: Rayzell Ryven Chau (BI24110272)
 *
 * Student pilih syarikat, isi tarikh latihan dan submit placement. Lepas tu supervisor dan coordinator approve (approval.php).
 */
if (!isset($resource)) { http_response_code(403); exit; }
if ($resource !== 'placement') return;
$userId = requireLogin();

// Check tarikh betul-betul valid dan dalam format Y-m-d (contoh 2027-01-27)
function validDate(string $d): bool {
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

/* GET: tengok placement sekarang, status layak ke tak, dan offer letter yang terakhir */
if ($method === 'GET') {
    $stmt = $pdo->prepare(
        "SELECT p.id, p.company_id, c.company_name, p.position, p.start_date, p.end_date, p.status
         FROM placements p JOIN companies c ON c.id = p.company_id
         WHERE p.user_id = ?"
    );
    $stmt->execute([$userId]);
    $placement = $stmt->fetch() ?: null;

    $stmt = $pdo->prepare(
        "SELECT id, original_name, uploaded_at FROM documents
         WHERE user_id = ? AND doc_type = 'offer_letter' ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$userId]);
    $offer = $stmt->fetch() ?: null;

    apiResponse(true, "Placement retrieved", [
        "placement"    => $placement,
        "eligible"     => isEligible($pdo, $userId),
        "offer_letter" => $offer
    ]);
}

/* POST = buat placement baru, PUT = kemaskini placement */
if ($method === 'POST' || $method === 'PUT') {
    // Student kena layak dulu (eligibility dan transcript) baru boleh submit placement
    if (!isEligible($pdo, $userId)) {
        apiResponse(false, "Complete the eligibility checklist and upload your transcript first", null, 403);
    }

    // Satu student cuma boleh ada satu placement
    $stmt = $pdo->prepare("SELECT id, status FROM placements WHERE user_id = ?");
    $stmt->execute([$userId]);
    $existing = $stmt->fetch();

    if ($method === 'POST' && $existing) {
        apiResponse(false, "You already have a placement. Update it instead.", null, 409);
    }
    if ($method === 'PUT' && !$existing) {
        apiResponse(false, "No placement to update", null, 404);
    }
    if ($existing && $existing['status'] === 'Approved') {
        apiResponse(false, "An approved placement cannot be changed", null, 409);
    }

    // Ambil input dari form, lepas tu check satu-satu
    $companyId = (int)($input['company_id'] ?? 0);
    $position  = trim($input['position'] ?? '');
    $start     = trim($input['start_date'] ?? '');
    $end       = trim($input['end_date'] ?? '');

    $errors = [];
    $stmt = $pdo->prepare("SELECT id FROM companies WHERE id = ?");
    $stmt->execute([$companyId]);
    if (!$stmt->fetch())                       $errors[] = "Please choose a valid company";
    if ($position === '')                      $errors[] = "Position is required";
    if (!validDate($start))                    $errors[] = "Start date is invalid";
    if (!validDate($end))                      $errors[] = "End date is invalid";
    if (validDate($start) && validDate($end) && $end <= $start) {
        $errors[] = "End date must be after the start date";
    }

    $stmt = $pdo->prepare(
        "SELECT id FROM documents WHERE user_id = ? AND doc_type = 'offer_letter' ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$userId]);
    // Offer letter mesti dah diupload dulu sebelum boleh submit placement
    $offerId = $stmt->fetchColumn();
    if (!$offerId)                             $errors[] = "Upload your offer letter first";

    if ($errors) apiResponse(false, "Validation failed", $errors, 400);

    // Placement baru: status mula-mula "Submitted", lepas tu tunggu academic supervisor
    if ($method === 'POST') {
        $stmt = $pdo->prepare(
            "INSERT INTO placements (user_id, company_id, position, start_date, end_date, status, offer_letter_id)
             VALUES (?, ?, ?, ?, ?, 'Submitted', ?)"
        );
        $stmt->execute([$userId, $companyId, $position, $start, $end, $offerId]);
        apiResponse(true, "Placement submitted", ["id" => $pdo->lastInsertId()], 201);
    }

    $stmt = $pdo->prepare(
        "UPDATE placements
         SET company_id = ?, position = ?, start_date = ?, end_date = ?, offer_letter_id = ?, status = 'Submitted'
         WHERE id = ? AND user_id = ?"
    );
    // Lepas edit, status balik ke Submitted supaya supervisor semak semula
    $stmt->execute([$companyId, $position, $start, $end, $offerId, $existing['id'], $userId]);
    apiResponse(true, "Placement updated");
}
