<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, PUT, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$method  = $_SERVER['REQUEST_METHOD'];
$pdo     = get_db();
$id_lain = isset($_GET['id']) ? (int)$_GET['id'] : null;

$prodi_valid = [
    'Bisnis Digital',
    'Ilmu Komputer',
    'Ilmu Keperawatan',
    'Gizi',
    'Kewirausahaan',
    'Kebidanan',
    'Ners',
];

// ── GET profil publik mahasiswa lain (tanpa login) ─────────────
if ($method === 'GET' && $id_lain) {
    $stmt = $pdo->prepare('
        SELECT m.id, m.nama_lengkap, m.prodi, m.angkatan,
               COUNT(b.id) AS jumlah_buku_dijual
        FROM mahasiswa m
        LEFT JOIN buku b ON b.penjual_id = m.id AND b.status = "tersedia"
        WHERE m.id = ? AND m.is_aktif = 1
        GROUP BY m.id
    ');
    $stmt->execute([$id_lain]);
    $profil = $stmt->fetch();
    if (!$profil) { http_response_code(404); echo json_encode(['error' => 'Pengguna tidak ditemukan.']); exit; }
    echo json_encode($profil);
    exit;
}

$mhs = wajib_login();

// ── GET — Profil sendiri + statistik ─────────────────────────
if ($method === 'GET') {
    $stmt = $pdo->prepare('
        SELECT m.id, m.nama_lengkap, m.email, m.no_whatsapp, m.prodi, m.angkatan, m.dibuat_pada, m.role,
               (SELECT COUNT(*) FROM buku WHERE penjual_id = m.id AND status = "tersedia") AS buku_aktif,
               (SELECT COUNT(*) FROM buku WHERE penjual_id = m.id AND status = "terjual")  AS buku_terjual,
               (SELECT COUNT(*) FROM pesanan WHERE pembeli_id = m.id)                      AS total_pembelian
        FROM mahasiswa m WHERE m.id = ?
    ');
    $stmt->execute([$mhs['id']]);
    echo json_encode($stmt->fetch());
    exit;
}

// ── PUT — Update profil ───────────────────────────────────────
if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    if (!empty($body['prodi']) && !in_array($body['prodi'], $prodi_valid, true)) {
        http_response_code(422);
        echo json_encode(['error' => 'Program studi tidak valid. Pilih salah satu dari: ' . implode(', ', $prodi_valid)]);
        exit;
    }

    $boleh = ['nama_lengkap','no_whatsapp','prodi','angkatan'];
    $set   = []; $params = [];

    // Nomor WhatsApp baru harus dicek belum dipakai akun lain (1 nomor = 1 akun).
    if (!empty($body['no_whatsapp'])) {
        $wa_normal = normalisasi_no_wa($body['no_whatsapp']);
        $suffix    = substr($wa_normal, -9);
        if ($suffix !== '') {
            $cek_wa = $pdo->prepare("SELECT id, no_whatsapp FROM mahasiswa WHERE no_whatsapp LIKE CONCAT('%', ?) AND id != ?");
            $cek_wa->execute([$suffix, $mhs['id']]);
            foreach ($cek_wa->fetchAll() as $row) {
                if (normalisasi_no_wa($row['no_whatsapp']) === $wa_normal) {
                    http_response_code(409);
                    echo json_encode(['error' => 'Nomor WhatsApp ini sudah digunakan oleh akun lain.']);
                    exit;
                }
            }
        }
    }

    foreach ($boleh as $col) {
        if (!empty($body[$col])) {
            $set[]    = "`$col` = ?";
            $params[] = $body[$col];
        }
    }

    // Ganti password jika disertakan
    if (!empty($body['password_baru'])) {
        if (strlen($body['password_baru']) < 8) {
            http_response_code(422);
            echo json_encode(['error' => 'Kata sandi baru minimal 8 karakter.']);
            exit;
        }
        $cek = $pdo->prepare('SELECT password_hash FROM mahasiswa WHERE id = ?');
        $cek->execute([$mhs['id']]);
        $row = $cek->fetch();
        if (empty($body['password_lama']) || !password_verify($body['password_lama'], $row['password_hash'])) {
            http_response_code(403);
            echo json_encode(['error' => 'Kata sandi lama tidak cocok.']);
            exit;
        }
        $set[]    = '`password_hash` = ?';
        $params[] = password_hash($body['password_baru'], PASSWORD_BCRYPT);
    }

    if (empty($set)) {
        http_response_code(422);
        echo json_encode(['error' => 'Tidak ada data untuk diperbarui.']);
        exit;
    }

    $params[] = $mhs['id'];
    $pdo->prepare('UPDATE mahasiswa SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($params);
    echo json_encode(['success' => true, 'message' => 'Profil berhasil diperbarui.']);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method tidak diizinkan.']);
