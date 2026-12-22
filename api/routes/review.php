<?php
if (!isset($resource)) { http_response_code(403); exit; }
if ($resource !== 'review') return;          // must come before requireRole
$supervisorId = requireRole('academic_supervisor');

/* GET /review/students: only the students assigned to me */
if ($method === 'GET' && $action === 'students') {
    $stmt = $pdo->prepare(
        "SELECT u.id, u.matric_no, u.full_name, u.programme, u.semester
         FROM supervisor_assignments a
         JOIN users u ON u.id = a.student_id
         WHERE a.supervisor_id = ?
         ORDER BY u.full_name"
    );
    $stmt->execute([$supervisorId]);
    apiResponse(true, "Students retrieved", $stmt->fetchAll());
}