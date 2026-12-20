// Matrix Number : BI24110272
// Name : Rayzell Ryven Chau
// Individual Assignment 1
// Semester 1 - 2026/2027
// KK34703 Web Engineering

<?php
if (!isset($resource)) { http_response_code(403); exit; }
if ($resource !== 'documents') return;
$userId = requireLogin();

$uploadDir = __DIR__ . '/../../uploads/';
$types = ['transcript' => 'transcript', 'offer_letter' => 'offer_letter'];

/* UPLOAD: POST /documents/transcript (later also /documents/offer_letter) */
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

    // Keep the old transcript's details so we can replace it
    $old = $pdo->prepare("SELECT id, stored_name FROM documents WHERE user_id = ? AND doc_type = ?");
    $old->execute([$userId, $docType]);
    $oldRows = $old->fetchAll();

    $stmt = $pdo->prepare(
        "INSERT INTO documents (user_id, doc_type, original_name, stored_name) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$userId, $docType, substr(basename($f['name']), 0, 255), $stored]);
    $newId = $pdo->lastInsertId();

    if ($docType === 'offer_letter') {
        // Point the placement (if any) at the new file BEFORE deleting the old one
        $pdo->prepare("UPDATE placements SET offer_letter_id = ? WHERE user_id = ?")
            ->execute([$newId, $userId]);
    }
    foreach ($oldRows as $o) {   // a student keeps only their latest file of each type
        $pdo->prepare("DELETE FROM documents WHERE id = ?")->execute([$o['id']]);
        @unlink($uploadDir . $o['stored_name']);
    }
    apiResponse(true, "File uploaded", ["id" => $newId], 201);
}

/* DOWNLOAD: GET /documents/{id}/download (owner only) */
if ($method === 'GET' && ctype_digit((string)$action) && ($segments[2] ?? '') === 'download') {
    $stmt = $pdo->prepare("SELECT stored_name FROM documents WHERE id = ? AND user_id = ?");
    $stmt->execute([(int)$action, $userId]);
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