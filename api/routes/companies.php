<?php
/*
 * Module 3: Company & Training Provider
 * Dibuat oleh: Rayzell Ryven Chau (BI24110272)
 *
 * Senarai syarikat yang student boleh pilih untuk latihan industri.
 */
if ($resource !== 'companies') return;
requireLogin();

/* GET: senarai syarikat. Kalau ada ?search=..., cari ikut nama syarikat, bidang latihan atau lokasi */
if ($method === 'GET') {
    $search = trim($_GET['search'] ?? '');
    if ($search !== '') {
        // Tanda % maksudnya cari perkataan tu di mana-mana dalam teks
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
