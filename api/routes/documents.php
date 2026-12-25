<?php
if (!isset($resource)) { http_response_code(403); exit; }
if ($resource !== 'documents') return;
$userId = requireLogin();

$uploadDir = __DIR__ . '/../../uploads/';
$types = [
    'transcript' => 'transcript',
    'offer_letter' => 'offer_letter',
    'training_form' => 'training_form',
    'report' => 'report',
    'other' => 'other'
];

/* LIST: GET /documents */
if ($method === 'GET' && $action === null) {
    $stmt = $pdo->prepare(
        "SELECT id, doc_type, original_name, uploaded_at, status
         FROM documents
         WHERE user_id = ?
         ORDER BY uploaded_at DESC, id DESC"
    );
    $stmt->execute([$userId]);
    apiResponse(true, "Documents retrieved", $stmt->fetchAll());
}

/* UPLOAD: POST /documents/{type} */
if ($method === 'POST' && $action !== null && isset($types[$action])) {
    $docType = $types[$action];

    if ($docType === 'offer_letter') {
        $chk = $pdo->prepare("SELECT status FROM placements WHERE user_id = ?");
        $chk->execute([$userId]);
        if ($chk->fetchColumn() === 'Approved') {
            apiResponse(false, "Your placement is approved. The offer letter can no longer be changed.", null, 409);
        }
    }

    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        apiResponse(false, "No file received, or the upload failed (max 2 MB)", null, 400);
    }
    $f = $_FILES['file'];

    if ($f['size'] > 2 * 1024 * 1024) {
        apiResponse(false, "File is too large (max 2 MB)", null, 400);
    }

    // Three checks: extension, real MIME type, and PDF signature
    $ext  = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $head = file_get_contents($f['tmp_name'], false, null, 0, 5);
    if ($ext !== 'pdf' || $mime !== 'application/pdf' || $head !== '%PDF-') {
        apiResponse(false, "Only PDF files are allowed", null, 400);
    }

    if (!is_dir($uploadDir)) { mkdir($uploadDir, 0755, true); }
    $stored = bin2hex(random_bytes(16)) . '.pdf';   // random name, never the user's name
    if (!move_uploaded_file($f['tmp_name'], $uploadDir . $stored)) {
        apiResponse(false, "Could not save the file", null, 500);
    }

    $status = in_array($docType, ['transcript', 'offer_letter'], true) ? 'Submitted' : 'Draft';
    $stmt = $pdo->prepare(
        "INSERT INTO documents (user_id, doc_type, original_name, stored_name, status) VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$userId, $docType, substr(basename($f['name']), 0, 255), $stored, $status]);
    $newId = $pdo->lastInsertId();

    if ($docType === 'offer_letter') {
        // Point the placement (if any) at the new file BEFORE deleting the old one
        $pdo->prepare("UPDATE placements SET offer_letter_id = ? WHERE user_id = ?")
            ->execute([$newId, $userId]);
    }
    if ($docType === 'offer_letter') {
        // A new offer letter must be checked by the supervisor again
        $pdo->prepare("UPDATE placements SET status = 'Submitted' WHERE user_id = ? AND status = 'Recommended'")
            ->execute([$userId]);
    }
    if (in_array($docType, ['transcript', 'offer_letter'], true)) {
        $old = $pdo->prepare(
            "SELECT id, stored_name FROM documents
             WHERE user_id = ? AND doc_type = ? AND id != ?"
        );
        $old->execute([$userId, $docType, $newId]);
        foreach ($old->fetchAll() as $o) {
            $pdo->prepare("DELETE FROM documents WHERE id = ?")->execute([$o['id']]);
            @unlink($uploadDir . $o['stored_name']);
        }
    }
    apiResponse(true, "File uploaded", ["id" => $newId, "status" => $status], 201);
}

/* DELETE: DELETE /documents/{id} */
if ($method === 'DELETE' && ctype_digit((string)$action)) {
    $stmt = $pdo->prepare(
        "SELECT doc_type, stored_name FROM documents WHERE id = ? AND user_id = ?"
    );
    $stmt->execute([(int)$action, $userId]);
    $doc = $stmt->fetch();
    if (!$doc) {
        apiResponse(false, "Document not found", null, 404);
    }
    if ($doc['doc_type'] === 'offer_letter') {
        $chk = $pdo->prepare("SELECT status FROM placements WHERE user_id = ?");
        $chk->execute([$userId]);
        if ($chk->fetchColumn() === 'Approved') {
            apiResponse(false, "Approved placement documents cannot be deleted", null, 409);
        }
    }

    if ($doc['doc_type'] === 'offer_letter') {
        $pdo->prepare("UPDATE placements SET offer_letter_id = NULL WHERE user_id = ?")
            ->execute([$userId]);
        $pdo->prepare("UPDATE placements SET status = 'Submitted' WHERE user_id = ? AND status = 'Recommended'")
            ->execute([$userId]);
    }
    // Delete the row only after the placement no longer points to it (foreign key)
    $pdo->prepare("DELETE FROM documents WHERE id = ? AND user_id = ?")
        ->execute([(int)$action, $userId]);
    @unlink($uploadDir . $doc['stored_name']);
    apiResponse(true, "Document deleted");
}

/* DOWNLOAD: GET /documents/{id}/download (owner or academic supervisor) */
if ($method === 'GET' && ctype_digit((string)$action) && ($segments[2] ?? '') === 'download') {
    if (($_SESSION['role'] ?? '') === 'academic_supervisor') {
        // Module 7: supervisor can view transcripts and offer letters only
        $stmt = $pdo->prepare(
            "SELECT d.stored_name FROM documents d
             JOIN supervisor_assignments a ON a.student_id = d.user_id
             WHERE d.id = ? AND a.supervisor_id = ?
               AND d.doc_type IN ('transcript', 'offer_letter')"
        );
        $stmt->execute([(int)$action, $userId]);
    } elseif (($_SESSION['role'] ?? '') === 'coordinator') {
        // The coordinator checks the offer letter before approving a placement
        $stmt = $pdo->prepare("SELECT stored_name FROM documents WHERE id = ? AND doc_type = 'offer_letter'");
        $stmt->execute([(int)$action]);
    } else {
        $stmt = $pdo->prepare("SELECT stored_name FROM documents WHERE id = ? AND user_id = ?");
        $stmt->execute([(int)$action, $userId]);
    }
    $doc  = $stmt->fetch();
    $file = $doc ? $uploadDir . $doc['stored_name'] : null;

    if (!$doc || !is_file($file)) {
        apiResponse(false, "Document not found", null, 404);
    }
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="document.pdf"');
    header('Content-Length: ' . filesize($file));
    readfile($file);
    exit;
}