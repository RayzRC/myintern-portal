<?php
if ($resource !== 'companies') return;
requireLogin();

if ($method === 'GET') {
    $search = trim($_GET['search'] ?? '');
    if ($search !== '') {
        $like = "%$search%";
        $stmt = $pdo->prepare(
            "SELECT * FROM companies
             WHERE company_name LIKE ? OR training_area LIKE ? OR location LIKE ?
             ORDER BY company_name"
        );
        $stmt->execute([$like, $like, $like]);
    } else {
        $stmt = $pdo->query("SELECT * FROM companies ORDER BY company_name");
    }
    $rows = $stmt->fetchAll();
    apiResponse(true, "Companies retrieved", ["count" => count($rows), "items" => $rows]);
}