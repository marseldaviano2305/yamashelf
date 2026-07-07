<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, PUT, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$mhs    = wajib_login();
$method = $_SERVER['REQUEST_METHOD'];
$pdo    = get_db();

// ── GET — Ambil notifikasi ────────────────────────────────────
if ($method === 'GET') {

    if (!empty($_GET['hanya_belum_dibaca'])) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM notifikasi WHERE penerima_id = ? AND sudah_dibaca = 0'
        );
        $stmt->execute([$mhs['id']]);
        echo json_encode(['belum_dibaca' => (int)$stmt->fetchColumn()]);
        exit;
    }

    $stmt = $pdo->prepare('
        SELECT n.id, n.tipe, n.pesan, n.sudah_dibaca, n.dibuat_pada,
               n.pesanan_id, n.buku_id,
               p.kode_pesanan,
               m.nama_lengkap AS nama_pengirim,
               m.no_whatsapp  AS wa_pengirim,
               b.judul AS judul_buku
        FROM notifikasi n
        LEFT JOIN pesanan   p ON p.id = n.pesanan_id
        LEFT JOIN mahasiswa m ON m.id = n.pengirim_id
        LEFT JOIN buku      b ON b.id = n.buku_id
        WHERE n.penerima_id = ?
        ORDER BY n.dibuat_pada DESC
        LIMIT 30
    ');
    $stmt->execute([$mhs['id']]);
    $notifs = $stmt->fetchAll();

    $pdo->prepare(
        'UPDATE notifikasi SET sudah_dibaca = 1 WHERE penerima_id = ? AND sudah_dibaca = 0'
    )->execute([$mhs['id']]);

    echo json_encode(['data' => $notifs]);
    exit;
}

if ($method === 'PUT') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if (!$id) { http_response_code(422); echo json_encode(['error' => 'ID diperlukan.']); exit; }
    $pdo->prepare(
        'UPDATE notifikasi SET sudah_dibaca = 1 WHERE id = ? AND penerima_id = ?'
    )->execute([$id, $mhs['id']]);
    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method tidak diizinkan.']);
