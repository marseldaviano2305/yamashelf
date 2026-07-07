<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$mhs    = wajib_login();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$pdo    = get_db();

// ── GET — Riwayat pesanan milik pembeli ──────────────────────
if ($method === 'GET') {
    if ($id) {
        $stmt = $pdo->prepare('
            SELECT p.*,
                   b.judul, b.penulis, b.warna_cover, b.harga,
                   mp.nama_lengkap AS nama_pembeli, mp.no_whatsapp AS wa_pembeli,
                   ms.nama_lengkap AS nama_penjual, ms.no_whatsapp AS wa_penjual,
                   (SELECT nama_file FROM foto_buku WHERE buku_id = b.id ORDER BY urutan LIMIT 1) AS foto_utama
            FROM pesanan p
            JOIN buku      b  ON b.id = p.buku_id
            JOIN mahasiswa mp ON mp.id = p.pembeli_id
            JOIN mahasiswa ms ON ms.id = b.penjual_id
            WHERE p.id = ? AND (p.pembeli_id = ? OR b.penjual_id = ? OR ? = "admin")
        ');
        $stmt->execute([$id, $mhs['id'], $mhs['id'], $mhs['role']]);
        $row = $stmt->fetch();
        if (!$row) {
            http_response_code(404);
            echo json_encode(['error' => 'Pesanan tidak ditemukan.']);
            exit;
        }
        echo json_encode($row);
        exit;
    }

    // Daftar pesanan
    $stmt = $pdo->prepare('
        SELECT p.id, p.kode_pesanan, p.harga_saat_beli AS total_harga,
               p.status, p.metode_serah, p.metode_serah_terima, p.dibuat_pada,
               b.judul, b.penulis,
               ms.nama_lengkap AS nama_penjual, ms.no_whatsapp AS wa_penjual,
               (SELECT nama_file FROM foto_buku WHERE buku_id = b.id ORDER BY urutan LIMIT 1) AS foto_utama
        FROM pesanan p
        JOIN buku      b  ON b.id = p.buku_id
        JOIN mahasiswa ms ON ms.id = b.penjual_id
        WHERE p.pembeli_id = ?
        ORDER BY p.dibuat_pada DESC
    ');
    $stmt->execute([$mhs['id']]);
    echo json_encode($stmt->fetchAll());
    exit;
}

// ── POST — Buat pesanan baru (dari checkout) ──────────────────
if ($method === 'POST') {
    if ($mhs['role'] === 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Akun admin hanya untuk memantau, tidak bisa membeli buku.']);
        exit;
    }

    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    if (empty($body['buku_ids']) || empty($body['metode_serah_terima'])) {
        http_response_code(422);
        echo json_encode(['error' => 'buku_ids dan metode_serah_terima wajib diisi.']);
        exit;
    }

    $metode_valid = ['cod_kampus', 'antar_jemput_kos', 'titik_kumpul_fakultas'];
    if (!in_array($body['metode_serah_terima'], $metode_valid)) {
        http_response_code(422);
        echo json_encode(['error' => 'Metode serah terima tidak valid.']);
        exit;
    }

    $buku_ids = array_map('intval', (array)$body['buku_ids']);
    if (empty($buku_ids)) {
        http_response_code(422);
        echo json_encode(['error' => 'Pilih minimal satu buku.']);
        exit;
    }

    $placeholders = implode(',', array_fill(0, count($buku_ids), '?'));
    $stmt = $pdo->prepare("
        SELECT b.id, b.harga, b.penjual_id, b.status, b.stok, b.judul,
               m.nama_lengkap AS nama_penjual
        FROM buku b
        JOIN mahasiswa m ON m.id = b.penjual_id
        WHERE b.id IN ($placeholders)
    ");
    $stmt->execute($buku_ids);
    $buku_list = $stmt->fetchAll(PDO::FETCH_UNIQUE);

    foreach ($buku_ids as $bid) {
        if (!isset($buku_list[$bid])) {
            http_response_code(422);
            echo json_encode(['error' => "Buku ID $bid tidak ditemukan."]);
            exit;
        }
        $b = $buku_list[$bid];
        if ($b['status'] !== 'tersedia' || $b['stok'] < 1) {
            http_response_code(409);
            echo json_encode(['error' => 'Buku "' . $b['judul'] . '" sudah tidak tersedia.']);
            exit;
        }
        if ($b['penjual_id'] == $mhs['id']) {
            http_response_code(409);
            echo json_encode(['error' => 'Kamu tidak bisa membeli buku milik sendiri.']);
            exit;
        }
    }

    $pdo->beginTransaction();
    try {
        $pesanan_ids  = [];
        $kode_terakhir = '';
        $lock_ph = implode(',', array_fill(0, count($buku_ids), '?'));
        $lock_stmt = $pdo->prepare("SELECT id, stok, status, judul FROM buku WHERE id IN ($lock_ph) FOR UPDATE");
        $lock_stmt->execute($buku_ids);
        $locked = $lock_stmt->fetchAll(PDO::FETCH_UNIQUE);
        foreach ($buku_ids as $bid) {
            if (!isset($locked[$bid]) || $locked[$bid]['status'] !== 'tersedia' || $locked[$bid]['stok'] < 1) {
                $pdo->rollBack();
                $judul = $locked[$bid]['judul'] ?? "ID $bid";
                http_response_code(409);
                echo json_encode(['error' => 'Buku "' . $judul . '" sudah tidak tersedia (habis dibeli orang lain).']);
                exit;
            }
        }

        $ins_pesanan    = $pdo->prepare('
            INSERT INTO pesanan (kode_pesanan, pembeli_id, buku_id, harga_saat_beli,
                                 metode_serah, metode_serah_terima, catatan)
            VALUES (?, ?, ?, ?, "cod", ?, ?)
        ');
        $upd_buku       = $pdo->prepare('
            UPDATE buku
            SET stok   = stok - 1,
                status = CASE WHEN stok <= 0 THEN "terjual" ELSE "tersedia" END
            WHERE id = ?
        ');
        $del_keranjang  = $pdo->prepare('DELETE FROM keranjang WHERE buku_id = ?');
        $ins_notif      = $pdo->prepare('
            INSERT INTO notifikasi (penerima_id, pengirim_id, pesanan_id, buku_id, tipe, pesan)
            VALUES (?, ?, ?, ?, "pesanan_masuk", ?)
        ');

        foreach ($buku_ids as $bid) {
            $b    = $buku_list[$bid];
            $kode = 'PB-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $kode_terakhir = $kode;

            $ins_pesanan->execute([
                $kode,
                $mhs['id'],
                $bid,
                $b['harga'],
                $body['metode_serah_terima'],
                $body['catatan'] ?? null,
            ]);
            $pesanan_id = $pdo->lastInsertId();
            $pesanan_ids[] = $pesanan_id;

            $upd_buku->execute([$bid]);
            $del_keranjang->execute([$bid]);

            $label_metode = [
                'cod_kampus'            => 'COD di Area Kampus',
                'antar_jemput_kos'      => 'Antar Jemput Kos',
                'titik_kumpul_fakultas' => 'Titik Kumpul Fakultas',
            ];
            $pesan_notif = $mhs['nama_lengkap'] . ' memesan buku "' . $b['judul'] .
                           '" · Metode: ' . ($label_metode[$body['metode_serah_terima']] ?? '-') .
                           ' · Kode: ' . $kode;
            $ins_notif->execute([$b['penjual_id'], $mhs['id'], $pesanan_id, $bid, $pesan_notif]);

            // Konfirmasi ke pembeli sendiri, supaya histori pesanan
            // juga muncul di notifikasi mereka (sebelumnya cuma
            // penjual yang dapat notifikasi saat order dibuat).
            $pesan_konfirmasi = 'Pesanan buku "' . $b['judul'] . '" berhasil dibuat · Kode: ' . $kode;
            $ins_notif->execute([$mhs['id'], $b['penjual_id'], $pesanan_id, $bid, $pesan_konfirmasi]);
        }

        $pdo->commit();
        http_response_code(201);
        echo json_encode([
            'success'      => true,
            'kode_pesanan' => $kode_terakhir,
            'pesanan_ids'  => $pesanan_ids,
        ]);
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Terjadi kesalahan: ' . $e->getMessage()]);
    }
    exit;
}

// ── PUT — Update status pesanan ───────────────────────────────
if ($method === 'PUT' && $id) {
    $body   = json_decode(file_get_contents('php://input'), true) ?? [];
    $status = $body['status'] ?? '';

    $status_valid = ['menunggu', 'selesai', 'dibatalkan'];
    if (!in_array($status, $status_valid)) {
        http_response_code(422);
        echo json_encode(['error' => 'Status tidak valid.']);
        exit;
    }

    $cek = $pdo->prepare('
        SELECT p.pembeli_id, b.penjual_id
        FROM pesanan p JOIN buku b ON b.id = p.buku_id
        WHERE p.id = ?
    ');
    $cek->execute([$id]);
    $pesanan = $cek->fetch();

    if (!$pesanan) {
        http_response_code(404);
        echo json_encode(['error' => 'Pesanan tidak ditemukan.']);
        exit;
    }
    if ($pesanan['pembeli_id'] != $mhs['id'] &&
        $pesanan['penjual_id'] != $mhs['id'] &&
        $mhs['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Tidak punya izin.']);
        exit;
    }

    $pdo->prepare('UPDATE pesanan SET status = ? WHERE id = ?')->execute([$status, $id]);

    // ── Kirim notifikasi ke pihak lain saat status berubah ──────
    // (tipe 'pesanan_dibatalkan' & 'pesanan_selesai' sudah ada di
    // skema database sejak awal, tapi sebelumnya tidak pernah
    // dipakai — makanya histori pesanan tidak pernah muncul di
    // notifikasi pembeli/penjual.)
    if ($status === 'dibatalkan' || $status === 'selesai') {
        $info = $pdo->prepare('
            SELECT b.id AS buku_id, b.judul, b.penjual_id, p.pembeli_id,
                   mp.nama_lengkap AS nama_pembeli,
                   ms.nama_lengkap AS nama_penjual
            FROM pesanan p
            JOIN buku b       ON b.id = p.buku_id
            JOIN mahasiswa mp ON mp.id = p.pembeli_id
            JOIN mahasiswa ms ON ms.id = b.penjual_id
            WHERE p.id = ?
        ');
        $info->execute([$id]);
        $inf = $info->fetch();

        if ($inf) {
            // Kirim ke lawan bicara dari siapa pun yang mengubah status
            $penerima_id = ($mhs['id'] == $inf['pembeli_id']) ? $inf['penjual_id'] : $inf['pembeli_id'];
            $siapa       = ($mhs['id'] == $inf['pembeli_id']) ? $inf['nama_pembeli'] : $inf['nama_penjual'];
            $tipe_notif  = $status === 'selesai' ? 'pesanan_selesai' : 'pesanan_dibatalkan';
            $teks_notif  = $status === 'selesai'
                ? $siapa . ' menandai pesanan buku "' . $inf['judul'] . '" sebagai selesai.'
                : $siapa . ' membatalkan pesanan buku "' . $inf['judul'] . '".';

            $pdo->prepare('
                INSERT INTO notifikasi (penerima_id, pengirim_id, pesanan_id, buku_id, tipe, pesan)
                VALUES (?, ?, ?, ?, ?, ?)
            ')->execute([$penerima_id, $mhs['id'], $id, $inf['buku_id'], $tipe_notif, $teks_notif]);
        }
    }

    if ($status === 'dibatalkan') {
        $item = $pdo->prepare('SELECT buku_id FROM pesanan WHERE id = ?');
        $item->execute([$id]);
        $row = $item->fetch();
        if ($row) {
            $pdo->prepare('
                UPDATE buku
                SET stok   = stok + 1,
                    status = CASE WHEN status = "ditarik" THEN "ditarik" ELSE "tersedia" END
                WHERE id = ?
            ')->execute([$row['buku_id']]);
        }
    }
    if ($status === 'selesai') {
        $item = $pdo->prepare('SELECT buku_id FROM pesanan WHERE id = ?');
        $item->execute([$id]);
        $row = $item->fetch();
        if ($row) {
            $pdo->prepare('UPDATE buku SET stok = GREATEST(stok, 0) WHERE id = ?')
                ->execute([$row['buku_id']]);
        }
    }

    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method tidak diizinkan.']);
