<?php
/*
 * config.php - Setting database
 *
 * Sambungan ke MySQL guna PDO. Semua route guna variable $pdo dari fail ni.
 */
// Setting database. Kalau guna XAMPP biasa, user root dan password kosong ja
$dbHost = '127.0.0.1';
$dbName = 'myintern_project';
$dbUser = 'root';
$dbPass = '';

// Cuba connect ke database. Kalau tak boleh, hantar error 500 dalam bentuk JSON
try {
    $pdo = new PDO(
        "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            // Kalau ada error SQL, PHP throw exception supaya senang tangkap
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Matikan emulate prepares supaya prepared statement betul-betul dari MySQL (lebih selamat)
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Detail error simpan dalam log ja, jangan tunjuk kepada user
    error_log("DB connection failed: " . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(["success" => false, "message" => "Database connection failed", "data" => null]);
    exit;
}
