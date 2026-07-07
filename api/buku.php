<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$pdo    = get_db();

// ── GET ───────────────────────────────────────────────────────
if ($method === 'GET') {

    // Detail satu buku
    if ($id) {
        $stmt = $pdo->prepare('
            SELECT b.*, k.slug AS kategori_slug, k.nama AS kategori_nama,
                   m.nama_lengkap AS penjual, m.prodi AS prodi_penjual, m.no_whatsapp AS wa_penjual,
                   GROUP_CONCAT(f.nama_file ORDER BY f.urutan) AS foto
            FROM buku b
            JOIN kategori k ON b.kategori_id = k.id
            JOIN mahasiswa m ON b.penjual_id  = m.id
            LEFT JOIN foto_buku f ON f.buku_id = b.id
            WHERE b.id = ?
            GROUP BY b.id
        ');
        $stmt->execute([$id]);
        $buku = $stmt->fetch();
        if (!$buku) { http_response_code(404); echo json_encode(['error' => 'Buku tidak ditemukan.']); exit; }

        if ($buku['status'] !== 'tersedia') {
            $token = ambil_token_dari_header();
            $mhs   = $token ? cek_sesi($token) : null;
            $pemilik = $mhs && ((int)$mhs['id'] === (int)$buku['penjual_id'] || $mhs['role'] === 'admin');
            if (!$pemilik) { http_response_code(404); echo json_encode(['error' => 'Buku tidak ditemukan.']); exit; }
        }

        $buku['foto'] = $buku['foto'] ? explode(',', $buku['foto']) : [];
        echo json_encode($buku);
        exit;
    }

    // Daftar buku dengan filter opsional
    $where  = ['b.status = "tersedia"'];
    $params = [];

    if (!empty($_GET['kategori'])) {
        $where[]  = 'k.slug = ?';
        $params[] = $_GET['kategori'];
    }
    if (!empty($_GET['kondisi'])) {
        $where[]  = 'b.kondisi = ?';
        $params[] = $_GET['kondisi'];
    }
    if (!empty($_GET['q'])) {
        $where[]  = '(b.judul LIKE ? OR b.penulis LIKE ?)';
        $params[] = '%' . $_GET['q'] . '%';
        $params[] = '%' . $_GET['q'] . '%';
    }
    if (!empty($_GET['harga_max'])) {
        $where[]  = 'b.harga <= ?';
        $params[] = (int)$_GET['harga_max'];
    }

    $sql = '
        SELECT b.id, b.judul, b.penulis, b.tahun_cetak, b.kondisi,
               b.harga, b.harga_asli, b.rak, b.warna_cover, b.stok,
               k.slug AS kategori_slug, k.nama AS kategori_nama,
               m.nama_lengkap AS penjual, m.prodi AS prodi_penjual,
               (SELECT nama_file FROM foto_buku WHERE buku_id = b.id ORDER BY urutan LIMIT 1) AS foto_utama
        FROM buku b
        JOIN kategori k ON b.kategori_id = k.id
        JOIN mahasiswa m ON b.penjual_id  = m.id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY b.dibuat_pada DESC
    ';

    // Pagination
    $per_halaman = max(1, min(50, (int)($_GET['per_halaman'] ?? 12)));
    $halaman     = max(1, (int)($_GET['halaman'] ?? 1));
    $offset      = ($halaman - 1) * $per_halaman;

    $count_stmt = $pdo->prepare(str_replace('SELECT b.id, b.judul, b.penulis, b.tahun_cetak, b.kondisi,
               b.harga, b.harga_asli, b.rak, b.warna_cover, b.stok,
               k.slug AS kategori_slug, k.nama AS kategori_nama,
               m.nama_lengkap AS penjual, m.prodi AS prodi_penjual,
               (SELECT nama_file FROM foto_buku WHERE buku_id = b.id ORDER BY urutan LIMIT 1) AS foto_utama', 'SELECT COUNT(*)', $sql));
    $count_stmt->execute($params);
    $total = (int)$count_stmt->fetchColumn();

    $stmt = $pdo->prepare($sql . " LIMIT $per_halaman OFFSET $offset");
    $stmt->execute($params);
    $buku = $stmt->fetchAll();

    echo json_encode([
        'data'        => $buku,
        'total'       => $total,
        'halaman'     => $halaman,
        'per_halaman' => $per_halaman,
        'total_halaman' => (int)ceil($total / $per_halaman),
    ]);
    exit;
}

// ── POST — Tambah buku baru ───────────────────────────────────
if ($method === 'POST') {
    $mhs  = wajib_login();
    if ($mhs['role'] === 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Akun admin hanya untuk memantau, tidak bisa menjual buku.']);
        exit;
    }
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    $wajib = ['judul','penulis','tahun_cetak','kondisi','harga','deskripsi','kategori_id'];
    foreach ($wajib as $k) {
        if (empty($body[$k])) {
            http_response_code(422);
            echo json_encode(['error' => "Field '$k' wajib diisi."]);
            exit;
        }
    }

    $kondisi_valid = ['sangat_baik','baik','cukup'];
    if (!in_array($body['kondisi'], $kondisi_valid)) {
        http_response_code(422);
        echo json_encode(['error' => 'Nilai kondisi tidak valid.']);
        exit;
    }

    $stok = isset($body['stok']) ? max(1, min(99, (int)$body['stok'])) : 1;
    // Buku baru selalu menunggu validasi admin dulu sebelum tampil di katalog
    $status_awal = 'menunggu_validasi';

    $stmt = $pdo->prepare('
        INSERT INTO buku (penjual_id, kategori_id, judul, penulis, tahun_cetak,
                          kondisi, harga, harga_asli, deskripsi, rak, warna_cover, stok, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $mhs['id'],
        (int)$body['kategori_id'],
        $body['judul'],
        $body['penulis'],
        (int)$body['tahun_cetak'],
        $body['kondisi'],
        (int)$body['harga'],
        !empty($body['harga_asli']) ? (int)$body['harga_asli'] : null,
        $body['deskripsi'],
        $body['rak'] ?? null,
        $body['warna_cover'] ?? '#15315C',
        $stok,
        $status_awal,
    ]);
    $buku_id = $pdo->lastInsertId();
    http_response_code(201);
    echo json_encode(['success' => true, 'id' => $buku_id]);
    exit;
}

// ── PUT — Edit buku ───────────────────────────────────────────
if ($method === 'PUT' && $id) {
    $mhs  = wajib_login();
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    // Pastikan buku milik penjual ini
    $cek = $pdo->prepare('SELECT penjual_id FROM buku WHERE id = ?');
    $cek->execute([$id]);
    $buku = $cek->fetch();
    if (!$buku) { http_response_code(404); echo json_encode(['error' => 'Buku tidak ditemukan.']); exit; }
    if ($buku['penjual_id'] != $mhs['id'] && $mhs['role'] !== 'admin') {
        http_response_code(403); echo json_encode(['error' => 'Tidak punya izin mengedit buku ini.']); exit;
    }

    $boleh_update = ['judul','penulis','tahun_cetak','kondisi','harga','harga_asli','deskripsi','rak','warna_cover','stok','status','kategori_id'];
    $set = []; $params = [];
    foreach ($boleh_update as $col) {
        if (array_key_exists($col, $body)) {
            $set[]    = "`$col` = ?";
            $params[] = $body[$col];
        }
    }
    if (empty($set)) { http_response_code(422); echo json_encode(['error' => 'Tidak ada data untuk diperbarui.']); exit; }

    $params[] = $id;
    $pdo->prepare('UPDATE buku SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($params);

    // Auto-sync status berdasarkan stok jika stok diubah (dan status tidak diubah manual)
    if (array_key_exists('stok', $body) && !array_key_exists('status', $body)) {
        $stok_baru = (int)$body['stok'];
        $cek_status = $pdo->prepare('SELECT status FROM buku WHERE id = ?');
        $cek_status->execute([$id]);
        $status_skrg = $cek_status->fetchColumn();
        if ($status_skrg !== 'ditarik') {
            $status_baru = $stok_baru > 0 ? 'tersedia' : 'terjual';
            $pdo->prepare('UPDATE buku SET status = ? WHERE id = ?')->execute([$status_baru, $id]);
        }
    }

    echo json_encode(['success' => true]);
    exit;
}

// ── DELETE — Tarik buku ───────────────────────────────────────
if ($method === 'DELETE' && $id) {
    $mhs = wajib_login();

    $cek = $pdo->prepare('SELECT penjual_id FROM buku WHERE id = ?');
    $cek->execute([$id]);
    $buku = $cek->fetch();
    if (!$buku) { http_response_code(404); echo json_encode(['error' => 'Buku tidak ditemukan.']); exit; }
    if ($buku['penjual_id'] != $mhs['id'] && $mhs['role'] !== 'admin') {
        http_response_code(403); echo json_encode(['error' => 'Tidak punya izin menghapus buku ini.']); exit;
    }
    
    $pdo->prepare('UPDATE buku SET status = "ditarik" WHERE id = ?')->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method tidak diizinkan.']);
