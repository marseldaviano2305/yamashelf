<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, PUT, DELETE, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$admin  = wajib_admin();
$method = $_SERVER['REQUEST_METHOD'];
$res    = $_GET['res'] ?? '';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$pdo    = get_db();

// ── GET — Daftar pengguna ──────────────────────────────────────
if ($method === 'GET' && $res === 'pengguna') {
    $stmt = $pdo->query('
        SELECT m.id, m.nama_lengkap, m.email, m.no_whatsapp, m.prodi, m.angkatan,
               m.role, m.is_aktif, m.dibuat_pada,
               (SELECT COUNT(*) FROM buku    WHERE penjual_id = m.id) AS jumlah_buku,
               (SELECT COUNT(*) FROM pesanan WHERE pembeli_id = m.id) AS jumlah_pesanan
        FROM mahasiswa m
        ORDER BY m.dibuat_pada DESC
    ');
    echo json_encode($stmt->fetchAll());
    exit;
}

// ── PUT — Ubah status aktif / role pengguna ───────────────────
if ($method === 'PUT' && $res === 'pengguna' && $id) {
    if ($id === (int)$admin['id']) {
        http_response_code(422);
        echo json_encode(['error' => 'Tidak bisa mengubah akun sendiri lewat panel ini.']);
        exit;
    }

    $target = $pdo->prepare('SELECT role FROM mahasiswa WHERE id = ?');
    $target->execute([$id]);
    $target_role = $target->fetchColumn();
    if ($target_role === false) {
        http_response_code(404);
        echo json_encode(['error' => 'Pengguna tidak ditemukan.']);
        exit;
    }

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $set = []; $params = [];

    if (array_key_exists('is_aktif', $body)) {
        $set[]    = 'is_aktif = ?';
        $params[] = $body['is_aktif'] ? 1 : 0;
    }
    if (array_key_exists('role', $body)) {
        // Role admin bersifat mutlak/permanen — begitu sebuah akun jadi admin,
        // tidak ada siapapun (termasuk admin lain) yang bisa menurunkan rolenya.
        if ($target_role === 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Role admin bersifat permanen dan tidak bisa diubah.']);
            exit;
        }
        if (!in_array($body['role'], ['mahasiswa', 'admin'], true)) {
            http_response_code(422);
            echo json_encode(['error' => 'Role tidak valid.']);
            exit;
        }
        $set[]    = 'role = ?';
        $params[] = $body['role'];
    }
    if (empty($set)) {
        http_response_code(422);
        echo json_encode(['error' => 'Tidak ada data untuk diperbarui.']);
        exit;
    }

    $params[] = $id;
    $pdo->prepare('UPDATE mahasiswa SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($params);

    // Jika dinonaktifkan, putuskan semua sesi login akun tsb
    if (array_key_exists('is_aktif', $body) && !$body['is_aktif']) {
        $pdo->prepare('DELETE FROM sesi WHERE mahasiswa_id = ?')->execute([$id]);
    }

    echo json_encode(['success' => true]);
    exit;
}

// ── DELETE — Hapus akun permanen ──────────────────────────────
if ($method === 'DELETE' && $res === 'pengguna' && $id) {
    if ($id === (int)$admin['id']) {
        http_response_code(422);
        echo json_encode(['error' => 'Tidak bisa menghapus akun sendiri.']);
        exit;
    }
    $cek = $pdo->prepare('SELECT id FROM mahasiswa WHERE id = ?');
    $cek->execute([$id]);
    if (!$cek->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Pengguna tidak ditemukan.']);
        exit;
    }
    // Semua data terkait (buku, pesanan, notifikasi, pesan, keranjang, sesi)
    // ikut terhapus otomatis lewat ON DELETE CASCADE di skema database.
    $pdo->prepare('DELETE FROM mahasiswa WHERE id = ?')->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

// ── GET — Semua buku (untuk kelola/edit oleh admin) ───────────
if ($method === 'GET' && $res === 'buku') {
    $where = []; $params = [];
    if (!empty($_GET['status'])) {
        $where[]  = 'b.status = ?';
        $params[] = $_GET['status'];
    }
    if (!empty($_GET['q'])) {
        $where[]  = 'b.judul LIKE ?';
        $params[] = '%' . $_GET['q'] . '%';
    }
    $sql = '
        SELECT b.id, b.judul, b.penulis, b.tahun_cetak, b.kondisi, b.harga, b.harga_asli,
               b.stok, b.status, b.deskripsi, b.kategori_id, b.dibuat_pada,
               k.nama AS kategori_nama,
               m.nama_lengkap AS penjual, m.no_whatsapp AS wa_penjual,
               (SELECT nama_file FROM foto_buku WHERE buku_id = b.id ORDER BY urutan LIMIT 1) AS foto_utama
        FROM buku b
        JOIN kategori  k ON k.id = b.kategori_id
        JOIN mahasiswa m ON m.id = b.penjual_id
        ' . (count($where) ? 'WHERE ' . implode(' AND ', $where) : '') . '
        ORDER BY (b.status = "menunggu_validasi") DESC, b.dibuat_pada DESC
        LIMIT 300
    ';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll());
    exit;
}

// ── GET — Buku menunggu validasi ──────────────────────────────
if ($method === 'GET' && $res === 'buku_pending') {
    $stmt = $pdo->query('
        SELECT b.id, b.judul, b.penulis, b.tahun_cetak, b.kondisi, b.harga, b.stok,
               b.deskripsi, b.dibuat_pada,
               k.nama AS kategori_nama,
               m.nama_lengkap AS penjual, m.no_whatsapp AS wa_penjual,
               (SELECT nama_file FROM foto_buku WHERE buku_id = b.id ORDER BY urutan LIMIT 1) AS foto_utama
        FROM buku b
        JOIN kategori  k ON k.id = b.kategori_id
        JOIN mahasiswa m ON m.id = b.penjual_id
        WHERE b.status = "menunggu_validasi"
        ORDER BY b.dibuat_pada ASC
    ');
    echo json_encode($stmt->fetchAll());
    exit;
}

// ── GET — Semua transaksi ─────────────────────────────────────
if ($method === 'GET' && $res === 'transaksi') {
    $where = [];
    $params = [];
    if (!empty($_GET['status'])) {
        $where[]  = 'p.status = ?';
        $params[] = $_GET['status'];
    }
    $sql = '
        SELECT p.id, p.kode_pesanan, p.harga_saat_beli, p.status,
               p.metode_serah_terima, p.dibuat_pada,
               b.judul,
               mp.nama_lengkap AS nama_pembeli,
               ms.nama_lengkap AS nama_penjual
        FROM pesanan p
        JOIN buku      b  ON b.id  = p.buku_id
        JOIN mahasiswa mp ON mp.id = p.pembeli_id
        JOIN mahasiswa ms ON ms.id = b.penjual_id
        ' . (count($where) ? 'WHERE ' . implode(' AND ', $where) : '') . '
        ORDER BY p.dibuat_pada DESC
        LIMIT 300
    ';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll());
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Resource tidak ditemukan.']);
