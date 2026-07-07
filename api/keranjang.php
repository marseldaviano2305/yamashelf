<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$mhs    = wajib_login();
$method = $_SERVER['REQUEST_METHOD'];
$pdo    = get_db();

// ── GET — Ambil isi keranjang ─────────────────────────────────
if ($method === 'GET') {
    $stmt = $pdo->prepare('
        SELECT k.id AS keranjang_id, b.id AS buku_id, b.judul, b.penulis,
               b.harga, b.warna_cover, b.kondisi, b.status, b.stok,
               m.nama_lengkap AS penjual,
               (SELECT nama_file FROM foto_buku WHERE buku_id = b.id ORDER BY urutan LIMIT 1) AS foto_utama
        FROM keranjang k
        JOIN buku b      ON b.id = k.buku_id
        JOIN mahasiswa m ON m.id = b.penjual_id
        WHERE k.mahasiswa_id = ?
        ORDER BY k.ditambah_pada DESC
    ');
    $stmt->execute([$mhs['id']]);
    $items = $stmt->fetchAll();

    // Hitung total & jumlah hanya dari item yang masih tersedia
    $items_tersedia = array_filter($items, fn($i) => $i['status'] === 'tersedia' && $i['stok'] > 0);
    $total  = array_sum(array_column(array_values($items_tersedia), 'harga'));
    $jumlah = count($items_tersedia);
    echo json_encode(['items' => $items, 'total' => $total, 'jumlah' => $jumlah]);
    exit;
}

// ── POST — Tambah ke keranjang ────────────────────────────────
if ($method === 'POST') {
    if ($mhs['role'] === 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Akun admin hanya untuk memantau, tidak bisa berbelanja.']);
        exit;
    }

    $body    = json_decode(file_get_contents('php://input'), true) ?? [];
    $buku_id = (int)($body['buku_id'] ?? 0);

    if (!$buku_id) {
        http_response_code(422);
        echo json_encode(['error' => 'buku_id wajib diisi.']);
        exit;
    }

    // Validasi buku ada dan tersedia
    $cek = $pdo->prepare('SELECT penjual_id, status, stok FROM buku WHERE id = ?');
    $cek->execute([$buku_id]);
    $buku = $cek->fetch();

    if (!$buku) {
        http_response_code(404);
        echo json_encode(['error' => 'Buku tidak ditemukan.']);
        exit;
    }
    if ($buku['status'] !== 'tersedia' || $buku['stok'] < 1) {
        http_response_code(409);
        echo json_encode(['error' => 'Buku sudah tidak tersedia.']);
        exit;
    }
    if ($buku['penjual_id'] == $mhs['id']) {
        http_response_code(409);
        echo json_encode(['error' => 'Tidak bisa memasukkan buku milik sendiri ke keranjang.']);
        exit;
    }

    // INSERT IGNORE menghindari duplikat 
    $pdo->prepare('INSERT IGNORE INTO keranjang (mahasiswa_id, buku_id) VALUES (?, ?)')
        ->execute([$mhs['id'], $buku_id]);

    http_response_code(201);
    echo json_encode(['success' => true, 'message' => 'Buku ditambahkan ke keranjang.']);
    exit;
}

// ── DELETE — Hapus item atau kosongkan keranjang ──────────────
if ($method === 'DELETE') {

    if (!empty($_GET['clear'])) {
        $pdo->prepare('DELETE FROM keranjang WHERE mahasiswa_id = ?')->execute([$mhs['id']]);
        echo json_encode(['success' => true, 'message' => 'Keranjang dikosongkan.']);
        exit;
    }

    $id = (int)($_GET['id'] ?? 0);
    if (!$id) {
        http_response_code(422);
        echo json_encode(['error' => 'Parameter id atau clear wajib disertakan.']);
        exit;
    }

    $del = $pdo->prepare('DELETE FROM keranjang WHERE id = ? AND mahasiswa_id = ?');
    $del->execute([$id, $mhs['id']]);

    if ($del->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Item tidak ditemukan di keranjangmu.']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'Item dihapus dari keranjang.']);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method tidak diizinkan.']);
