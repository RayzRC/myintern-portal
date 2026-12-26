<?php
/*
 * Module 1: User & Student Profile Management (register, login, logout)
 * Dibuat oleh: Rayzell Ryven Chau (BI24110272)
 *
 * Fail ni handle daftar akaun, login, logout dan forgot password.
 * Password semua disimpan dalam bentuk hash, bukan password asal.
 */
if ($resource !== 'auth') return;

/* REGISTER: student daftar akaun baru. POST /auth/register */
if ($method === 'POST' && $action === 'register') {
    // Ambil data dari form dan buang space di kiri kanan
    $matric    = strtoupper(trim($input['matric_no'] ?? ''));
    $name      = trim($input['full_name'] ?? '');
    $email     = trim($input['email'] ?? '');
    $phone     = trim($input['phone'] ?? '');
    $programme = trim($input['programme'] ?? '');
    $semester  = (int)($input['semester'] ?? 0);
    $password  = $input['password'] ?? '';

    // Check semua input dulu. Kalau ada yang salah, kumpul dalam array errors
    $errors = [];
    if (!preg_match('/^BI\d{8}$/', $matric))             $errors[] = "Matric No. must start with BI followed by 8 digits (e.g. BI23110001). This portal is for FKI students.";
    if ($name === '')                                    $errors[] = "Full name is required";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))      $errors[] = "Valid email is required";
    if (!preg_match('/^\d{10,11}$/', $phone))            $errors[] = "Phone must be 10-11 digits";
    if ($programme === '')                               $errors[] = "Programme is required";
    if ($semester < 1 || $semester > 12)                 $errors[] = "Semester must be between 1 and 12";
    if (strlen($password) < 8)                           $errors[] = "Password must be at least 8 characters";
    if ($errors) apiResponse(false, "Validation failed", $errors, 400);

    // Masukkan user baru dalam database. Password disimpan sebagai hash, bukan password asal
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO users (matric_no, full_name, email, phone, programme, semester, password_hash)
             VALUES (?,?,?,?,?,?,?)"
        );
        $stmt->execute([$matric, $name, $email, $phone, $programme, $semester,
                        password_hash($password, PASSWORD_DEFAULT)]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {   // kod 23000 maksudnya matric no atau email dah ada orang guna
            apiResponse(false, "Matric No. or email is already registered", null, 409);
        }
        throw $e;
    }
    apiResponse(true, "Registration successful", ["id" => $pdo->lastInsertId()], 201);
}

/* LOGIN: boleh guna email atau matric no. POST /auth/login */
if ($method === 'POST' && $action === 'login') {
    $login    = trim($input['login'] ?? '');
    $password = $input['password'] ?? '';
    if ($login === '' || $password === '') {
        apiResponse(false, "Login and password are required", null, 400);
    }

    // Cari user guna email atau matric no
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR matric_no = ?");
    $stmt->execute([$login, strtoupper($login)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        apiResponse(false, "Invalid login or password", null, 401);
    }

    // Login berjaya: tukar session id (elak session fixation), lepas tu simpan id dan role dalam session
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role']    = $user['role'];
    // Buang password hash sebelum hantar ke frontend, tak boleh bocor
    unset($user['password_hash']);
    apiResponse(true, "Login successful", $user);
}

/* FORGOT PASSWORD: untuk semua role. POST /auth/reset
   Bahagian ini untuk user reset password melalui forgot password, tapi user tidak akan kena
   email untuk reset password. Cuma isi credentials ja (matric no. atau staff ID, email dan
   nombor telefon). Kalau semua sama dengan data dalam akaun, baru boleh set password baru.
      (XAMPP tak boleh hantar email, sebab tu kita guna cara ni.) */
if ($method === 'POST' && $action === 'reset') {
    $matric   = strtoupper(trim($input['matric_no'] ?? ''));
    $email    = trim($input['email'] ?? '');
    $phone    = trim($input['phone'] ?? '');
    $password = $input['password'] ?? '';

    if ($matric === '' || $email === '' || $phone === '') {
        apiResponse(false, "Matric No., email and mobile number are required", null, 400);
    }
    // Password baru mesti sekurang-kurangnya 8 aksara
    if (strlen($password) < 8) {
        apiResponse(false, "Password must be at least 8 characters", null, 400);
    }
    $stmt = $pdo->prepare(
        "SELECT id FROM users WHERE matric_no = ? AND email = ? AND phone = ?"
    );
    // Kalau ada satu pun yang tak sama, kita anggap tiada akaun yang sepadan
    $stmt->execute([$matric, $email, $phone]);
    $row = $stmt->fetch();
    if (!$row) {
        apiResponse(false, "The details do not match any account", null, 404);
    }
    // Semua betul, simpan password baru (dalam bentuk hash)
    $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
        ->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    apiResponse(true, "Password changed");
}

/* ME: frontend panggil ni bila page load untuk tahu user masih login ke tak. GET /auth/me */
if ($method === 'GET' && $action === 'me') {
    $id = requireLogin();
    $stmt = $pdo->prepare(
        "SELECT id, matric_no, full_name, email, phone, programme, semester, role FROM users WHERE id = ?"
    );
    $stmt->execute([$id]);
    apiResponse(true, "Logged in", $stmt->fetch());
}

/* LOGOUT: padam session. POST /auth/logout */
if ($method === 'POST' && $action === 'logout') {
    $_SESSION = [];
    session_destroy();
    apiResponse(true, "Logged out");
}
