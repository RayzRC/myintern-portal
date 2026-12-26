<?php
/*
 * api.php - Front Controller untuk semua API MyIntern
 *
 * Semua request dari frontend (app.js) masuk sini dulu. Lepas tu fail ni hantar
 * request tu ke fail yang betul dalam folder routes/.
 */
// Setting session cookie: httponly supaya JavaScript tak boleh baca cookie,
// samesite Lax untuk kurangkan risiko serangan CSRF
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . '/config.php';
// Minimum credit hour yang student kena ada sebelum boleh buat placement
define('MIN_CREDIT_HOURS', 110);

// Satu function untuk semua jawapan API. Semua response ada success, message dan data
function apiResponse(bool $success, string $message, $data = null, int $status = 200): void {
    http_response_code($status);
    echo json_encode(["success" => $success, "message" => $message, "data" => $data]);
    exit;
}

// Kalau ada error yang kita tak jangka, simpan detail dalam log ja.
// User cuma nampak mesej biasa (rule security dari Lab 4)
set_exception_handler(function ($e) {
    error_log($e->getMessage());
    apiResponse(false, "Server error", null, 500);
});

// Pastikan user dah login. Kalau belum, terus hantar error 401
function requireLogin(): int {
    if (empty($_SESSION['user_id'])) {
        apiResponse(false, "Please log in first", null, 401);
    }
    return (int)$_SESSION['user_id'];
}

// Letak di atas route yang cuma role tertentu boleh guna, contoh: requireRole('academic_supervisor');
function requireRole(string ...$roles): int {
    $id = requireLogin();
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        apiResponse(false, "You do not have permission", null, 403);
    }
    return $id;
}

// Semak student layak ke tak untuk buat placement. Syaratnya:
// semua course ditick, credit hour cukup (minimum 110) dan transcript dah upload
function isEligible(PDO $pdo, int $userId): bool {
    $total = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM student_courses WHERE user_id = ? AND completed = 1");
    $stmt->execute([$userId]);
    $done = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT credit_hours_passed FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $credits = (int)$stmt->fetchColumn();   // NULL becomes 0

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE user_id = ? AND doc_type = 'transcript'");
    $stmt->execute([$userId]);
    $hasTranscript = (int)$stmt->fetchColumn() > 0;

    return $total > 0 && $done === $total && $credits >= MIN_CREDIT_HOURS && $hasTranscript;
}

// Router: pecahkan URL jadi bahagian-bahagian (idea sama macam Lab 5)
// Contoh /api/logbook/5/submit => resource = logbook, action = 5, segments[2] = submit
$method   = $_SERVER['REQUEST_METHOD'];
$uri      = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$apiPos   = strpos($uri, '/api/');
$path     = $apiPos !== false ? substr($uri, $apiPos + 5) : '';
$segments = explode('/', trim($path, '/'));
$resource = $segments[0] ?? '';
$action   = $segments[1] ?? null;

// Baca data JSON yang frontend hantar. Kalau bukan array, guna array kosong
$input = json_decode(file_get_contents("php://input"), true);
if (!is_array($input)) $input = [];

// Setiap fail dalam routes/ akan check sendiri URL tu untuk dia ke tak.
// Kalau bukan, dia return dan fail seterusnya pula check.
// Modul 1: Login, register dan forgot password (Rayzell)
require __DIR__ . '/routes/auth.php';
// Modul 1: Profile student (Rayzell)
require __DIR__ . '/routes/profile.php';
// Modul 3: Senarai syarikat (Rayzell)
require __DIR__ . '/routes/companies.php';
// Modul 2: Eligibility (Rayzell)
require __DIR__ . '/routes/eligibility.php';
// Modul 5: Document Management (Rachel)
require __DIR__ . '/routes/documents.php';
// Modul 4: Placement (Rayzell)
require __DIR__ . '/routes/placement.php';
// Modul 6: Weekly Logbook (Emmanuel)
require __DIR__ . '/routes/logbook.php';
// Modul 7: Supervisor Review dan Feedback (Grace)
require __DIR__ . '/routes/review.php';
// Modul 8: Student Dashboard (Nur Aaina)
require __DIR__ . '/routes/dashboard.php';
// Placement approval: supervisor recommend, coordinator approve
require __DIR__ . '/routes/approval.php';

// Kalau sampai sini, maksudnya tiada route yang sepadan
apiResponse(false, "Endpoint not found", null, 404);
