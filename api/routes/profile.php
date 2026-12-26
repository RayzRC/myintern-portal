<?php
/*
 * Module 1: User & Student Profile Management (profile)
 * Dibuat oleh: Rayzell Ryven Chau (BI24110272)
 *
 * Student tengok dan kemaskini maklumat diri. Matric no dan email tak boleh tukar.
 */
if ($resource !== 'profile') return;
$userId = requireLogin();

/* GET: ambil maklumat profile user yang tengah login */
if ($method === 'GET') {
    $stmt = $pdo->prepare(
        "SELECT id, matric_no, full_name, email, phone, programme, semester FROM users WHERE id = ?"
    );
    $stmt->execute([$userId]);
    apiResponse(true, "Profile retrieved", $stmt->fetch());
}

/* PUT: kemaskini profile (nama, nombor telefon, programme dan semester) */
if ($method === 'PUT') {
    $name      = trim($input['full_name'] ?? '');
    $phone     = trim($input['phone'] ?? '');
    $programme = trim($input['programme'] ?? '');
    $semester  = (int)($input['semester'] ?? 0);

    // Check input dulu sebelum simpan
    $errors = [];
    if ($name === '')                         $errors[] = "Full name is required";
    if (!preg_match('/^\d{10,11}$/', $phone)) $errors[] = "Phone must be 10-11 digits";
    if ($programme === '')                    $errors[] = "Programme is required";
    if ($semester < 1 || $semester > 12)      $errors[] = "Semester must be between 1 and 12";
    if ($errors) apiResponse(false, "Validation failed", $errors, 400);

    $stmt = $pdo->prepare(
        "UPDATE users SET full_name = ?, phone = ?, programme = ?, semester = ? WHERE id = ?"
    );
    $stmt->execute([$name, $phone, $programme, $semester, $userId]);
    apiResponse(true, "Profile updated");
}
