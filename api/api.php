<?php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . '/config.php';
define('MIN_CREDIT_HOURS', 110);

function apiResponse(bool $success, string $message, $data = null, int $status = 200): void {
    http_response_code($status);
    echo json_encode(["success" => $success, "message" => $message, "data" => $data]);
    exit;
}

// Any uncaught error: log the detail, show a generic message (Lab 4 security rule)
set_exception_handler(function ($e) {
    error_log($e->getMessage());
    apiResponse(false, "Server error", null, 500);
});

function requireLogin(): int {
    if (empty($_SESSION['user_id'])) {
        apiResponse(false, "Please log in first", null, 401);
    }
    return (int)$_SESSION['user_id'];
}

// Use at the top of a route that only some roles may use, e.g. requireRole('academic_supervisor');
function requireRole(string ...$roles): int {
    $id = requireLogin();
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        apiResponse(false, "You do not have permission", null, 403);
    }
    return $id;
}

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

// Router (same idea as Lab 5)
$method   = $_SERVER['REQUEST_METHOD'];
$uri      = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$apiPos   = strpos($uri, '/api/');
$path     = $apiPos !== false ? substr($uri, $apiPos + 5) : '';
$segments = explode('/', trim($path, '/'));
$resource = $segments[0] ?? '';
$action   = $segments[1] ?? null;

$input = json_decode(file_get_contents("php://input"), true);
if (!is_array($input)) $input = [];

require __DIR__ . '/routes/auth.php';
require __DIR__ . '/routes/profile.php';
require __DIR__ . '/routes/companies.php';
require __DIR__ . '/routes/eligibility.php';   
require __DIR__ . '/routes/documents.php';     
require __DIR__ . '/routes/placement.php';
require __DIR__ . '/routes/logbook.php';   
require __DIR__ . '/routes/review.php';
require __DIR__ . '/routes/dashboard.php';
require __DIR__ . '/routes/approval.php';

apiResponse(false, "Endpoint not found", null, 404);