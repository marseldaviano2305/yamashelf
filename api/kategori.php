<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

require_once __DIR__ . '/../includes/db.php';

$pdo  = get_db();
$stmt = $pdo->query('
    SELECT k.id, k.slug, k.nama,
           COUNT(b.id) AS jumlah_buku
    FROM kategori k
    LEFT JOIN buku b ON b.kategori_id = k.id AND b.status = "tersedia"
    GROUP BY k.id
    ORDER BY k.id
');
echo json_encode($stmt->fetchAll());
