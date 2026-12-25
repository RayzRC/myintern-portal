<?php
// Two-step placement approval, based on forms BLI-1 and BLI-2:
// Submitted -> Recommended / Not Recommended (academic supervisor, assigned students only)
// Recommended -> Approved / Rejected (coordinator)
if (!isset($resource)) { http_response_code(403); exit; }
if ($resource !== 'approval') return;          // must come before requireRole

$staffId = requireRole('academic_supervisor', 'coordinator');
$isCoordinator = $_SESSION['role'] === 'coordinator';

/* GET /approval/placements: every student, with their placement if any */
if ($method === 'GET' && $action === 'placements') {
    requireRole('coordinator');
    $stmt = $pdo->query(
        "SELECT u.id AS student_id, u.matric_no, u.full_name, u.programme,
                p.id, p.position, p.start_date, p.end_date, p.status, p.offer_letter_id,
                c.company_name
         FROM users u
         LEFT JOIN placements p ON p.user_id = u.id
         LEFT JOIN companies c ON c.id = p.company_id
         WHERE u.role = 'student'
         ORDER BY u.full_name"
    );
    apiResponse(true, "Placements retrieved", $stmt->fetchAll());
}

/* PUT /approval/placements/{id}/status */
if ($method === 'PUT' && $action === 'placements' && ($segments[3] ?? '') === 'status') {
    $placementId = (int)$segments[2];
    $status      = $input['status'] ?? '';
    // Each role has its own step
    $from    = $isCoordinator ? 'Recommended' : 'Submitted';
    $allowed = $isCoordinator ? ['Approved', 'Rejected'] : ['Recommended', 'Not Recommended'];
    if (!in_array($status, $allowed, true)) {
        apiResponse(false, "Invalid status", null, 400);
    }

    $sql    = "SELECT p.status, p.offer_letter_id FROM placements p WHERE p.id = ?";
    $params = [$placementId];
    if (!$isCoordinator) {
        $sql .= " AND p.user_id IN (SELECT student_id FROM supervisor_assignments WHERE supervisor_id = ?)";
        $params[] = $staffId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $placement = $stmt->fetch();

    if (!$placement) apiResponse(false, "Placement not found", null, 404);
    if ($placement['status'] !== $from) {
        apiResponse(false, "This step needs a placement with the status " . $from, null, 409);
    }
    if (in_array($status, ['Recommended', 'Approved'], true) && !$placement['offer_letter_id']) {
        apiResponse(false, "The offer letter is missing", null, 409);
    }

    $pdo->prepare("UPDATE placements SET status = ? WHERE id = ? AND status = ?")
        ->execute([$status, $placementId, $from]);
    apiResponse(true, "Placement marked as " . $status);
}
