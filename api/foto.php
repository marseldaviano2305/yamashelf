<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: POST, DELETE, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$mhs    = wajib_login();
$method = $_SERVER['REQUEST_METHOD'];
$pdo    = get_db();

// Direktori penyimpanan foto
define('UPLOAD_DIR', __DIR__ . '/../uploads/buku/');
define('UPLOAD_URL', 'uploads/buku/');

if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

// ── POST — Upload foto ────────────────────────────────────────
if ($method === 'POST') {
    $buku_id = (int)($_GET['buku_id'] ?? 0);
    if (!$buku_id) {
        http_response_code(422);
        echo json_encode(['error' => 'Parameter buku_id wajib ada.']);
        exit;
    }

    // Pastikan buku milik penjual ini
    $cek = $pdo->prepare('SELECT penjual_id FROM buku WHERE id = ?');
    $cek->execute([$buku_id]);
    $buku = $cek->fetch();
    if (!$buku) { http_response_code(404); echo json_encode(['error' => 'Buku tidak ditemukan.']); exit; }
    if ($buku['penjual_id'] != $mhs['id'] && $mhs['role'] !== 'admin') {
        http_response_code(403); echo json_encode(['error' => 'Tidak punya izin.']); exit;
    }
    
    // Cek jumlah foto yang sudah ada
    $jml = $pdo->prepare('SELECT COUNT(*) FROM foto_buku WHERE buku_id = ?');
    $jml->execute([$buku_id]);
    $total_foto = (int)$jml->fetchColumn();

    if (!isset($_FILES['foto'])) {
        http_response_code(422);
        echo json_encode(['error' => 'Tidak ada file yang diunggah. Gunakan field name "foto".']);
        exit;
    }

    // Normalisasi agar selalu array 
    $files = is_array($_FILES['foto']['name'])
        ? array_map(null, $_FILES['foto']['name'], $_FILES['foto']['type'], $_FILES['foto']['tmp_name'], $_FILES['foto']['error'], $_FILES['foto']['size'])
        : [[$_FILES['foto']['name'], $_FILES['foto']['type'], $_FILES['foto']['tmp_name'], $_FILES['foto']['error'], $_FILES['foto']['size']]];

    $tipe_valid = ['image/jpeg', 'image/png', 'image/webp'];
    $maks_size  = 2 * 1024 * 1024; 
    $hasil      = [];
    $urutan     = $total_foto + 1;

    foreach ($files as [$nama, $tipe, $tmp, $err, $ukuran]) {
        if ($total_foto >= 4) {
            $hasil[] = ['file' => $nama, 'error' => 'Maksimal 4 foto per buku.'];
            continue;
        }
        if ($err !== UPLOAD_ERR_OK) {
            $hasil[] = ['file' => $nama, 'error' => 'Upload gagal (kode: ' . $err . ').'];
            continue;
        }
        $finfo     = new finfo(FILEINFO_MIME_TYPE);
        $tipe_asli = $finfo->file($tmp);
        if (!in_array($tipe_asli, $tipe_valid)) {
            $hasil[] = ['file' => $nama, 'error' => 'Format tidak didukung. Gunakan JPG, PNG, atau WEBP.'];
            continue;
        }
        if ($ukuran > $maks_size) {
            $hasil[] = ['file' => $nama, 'error' => 'Ukuran file melebihi 2 MB.'];
            continue;
        }

        $ekstensi  = pathinfo($nama, PATHINFO_EXTENSION);
        $nama_baru = bin2hex(random_bytes(16)) . '.' . strtolower($ekstensi);
        $path      = UPLOAD_DIR . $nama_baru;

        if (!move_uploaded_file($tmp, $path)) {
            $hasil[] = ['file' => $nama, 'error' => 'Gagal menyimpan file di server.'];
            continue;
        }

        $pdo->prepare('INSERT INTO foto_buku (buku_id, nama_file, urutan) VALUES (?, ?, ?)')
            ->execute([$buku_id, $nama_baru, $urutan]);

        $total_foto++;
        $hasil[] = ['file' => $nama, 'url' => UPLOAD_URL . $nama_baru, 'urutan' => $urutan];
        $urutan++;
    }

    http_response_code(201);
    echo json_encode(['success' => true, 'foto' => $hasil]);
    exit;
}

// ── DELETE — Hapus satu foto ──────────────────────────────────
if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) {
        http_response_code(422);
        echo json_encode(['error' => 'Parameter id wajib ada.']);
        exit;
    }

    $stmt = $pdo->prepare('
        SELECT f.nama_file, b.penjual_id FROM foto_buku f
        JOIN buku b ON b.id = f.buku_id
        WHERE f.id = ?
    ');
    $stmt->execute([$id]);
    $foto = $stmt->fetch();

    if (!$foto) { http_response_code(404); echo json_encode(['error' => 'Foto tidak ditemukan.']); exit; }
    if ($foto['penjual_id'] != $mhs['id'] && $mhs['role'] !== 'admin') {
        http_response_code(403); echo json_encode(['error' => 'Tidak punya izin.']); exit;
    }

    $path = UPLOAD_DIR . $foto['nama_file'];
    if (file_exists($path)) @unlink($path);

    $pdo->prepare('DELETE FROM foto_buku WHERE id = ?')->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method tidak diizinkan.']);
