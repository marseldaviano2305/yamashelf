<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/chat_helpers.php';

$mhs    = wajib_login();
$method = $_SERVER['REQUEST_METHOD'];
$pdo    = get_db();

$pesanan_id = isset($_GET['pesanan_id']) ? (int)$_GET['pesanan_id'] : 0;

// ── GET tanpa pesanan_id — Daftar percakapan (kaya "beranda chat" WA) ──
// Menampilkan semua pesanan yang melibatkan mahasiswa ini (sebagai
// pembeli ATAU penjual), lengkap dengan pesan terakhir dan jumlah
// pesan yang belum dibaca, supaya bisa ditampilkan sebagai sidebar
// riwayat chat di sebelah kiri jendela percakapan.
if ($method === 'GET' && !$pesanan_id) {
    $daftar = ambil_daftar_chat($pdo, $mhs);
    echo json_encode(['data' => $daftar, 'saya_id' => $mhs['id']]);
    exit;
}

if (!$pesanan_id) {
    http_response_code(422);
    echo json_encode(['error' => 'pesanan_id wajib disertakan.']);
    exit;
}

$cek = $pdo->prepare('
    SELECT p.pembeli_id, b.penjual_id
    FROM pesanan p JOIN buku b ON b.id = p.buku_id
    WHERE p.id = ?
');
$cek->execute([$pesanan_id]);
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
    echo json_encode(['error' => 'Tidak punya akses ke percakapan ini.']);
    exit;
}

// ── GET — Ambil pesan ───────────────────────────────────────────
// Catatan: endpoint ini masih dipertahankan sebagai fallback (dipakai
// saat inisialisasi/load pertama chat.php sebelum koneksi SSE dibuka),
// tapi update pesan baru secara "hidup" sekarang lewat api/events.php.
if ($method === 'GET') {
    $sejak = isset($_GET['sejak']) ? (int)$_GET['sejak'] : 0;
    $messages = ambil_pesan_sejak($pdo, $pesanan_id, $sejak);

    // Info pesanan untuk header chat
    $info = $pdo->prepare('
        SELECT p.kode_pesanan, p.status, b.judul,
               mp.nama_lengkap AS nama_pembeli,
               ms.nama_lengkap AS nama_penjual,
               ms.no_whatsapp  AS wa_penjual
        FROM pesanan p
        JOIN buku b      ON b.id = p.buku_id
        JOIN mahasiswa mp ON mp.id = p.pembeli_id
        JOIN mahasiswa ms ON ms.id = b.penjual_id
        WHERE p.id = ?
    ');
    $info->execute([$pesanan_id]);
    $pesanan_info = $info->fetch();

    // Tandai notifikasi "pesan_baru" milik percakapan ini sebagai sudah
    // dibaca — supaya badge belum-dibaca di sidebar chat hilang begitu
    // percakapan dibuka, mirip perilaku WhatsApp.
    try {
        $pdo->prepare('
            UPDATE notifikasi
               SET sudah_dibaca = 1
             WHERE pesanan_id = ? AND penerima_id = ?
               AND tipe = "pesan_baru" AND sudah_dibaca = 0
        ')->execute([$pesanan_id, $mhs['id']]);
    } catch (Exception $e) { /* silent */ }

    echo json_encode([
        'pesanan'    => $pesanan_info,
        'pesan'      => $messages,
        'saya_id'    => $mhs['id'],
        'saya_nama'  => $mhs['nama_lengkap'],
    ]);
    exit;
}

// ── POST — Kirim pesan baru ───────────────────────────────────
if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $isi  = trim($body['isi'] ?? '');

    // Gunakan mb_strlen() kalau ekstensi mbstring aktif; kalau tidak,
    // fallback ke penghitungan karakter UTF-8 manual. Sebagian server
    // (terutama instalasi PHP minimal) tidak mengaktifkan mbstring
    // secara default, dan mb_strlen() akan fatal error kalau dipanggil
    // tanpa ekstensi itu — yang sebelumnya membuat SETIAP pengiriman
    // pesan chat gagal dengan error 500.
    $panjang_isi = function_exists('mb_strlen')
        ? mb_strlen($isi, 'UTF-8')
        : strlen(preg_replace('/[\x80-\xBF]/', '', $isi)); // hitung leading byte UTF-8 saja

    if ($isi === '' || $panjang_isi > 1000) {
        http_response_code(422);
        echo json_encode(['error' => 'Pesan tidak boleh kosong atau melebihi 1000 karakter.']);
        exit;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO pesan (pesanan_id, pengirim_id, isi) VALUES (?, ?, ?)'
    );
    $stmt->execute([$pesanan_id, $mhs['id'], $isi]);
    $new_id = $pdo->lastInsertId();

    // Ambil dibuat_pada LANGSUNG dari baris yang baru disimpan, alih-alih
    // menghitungnya lagi pakai date() di PHP. Kolom ini diisi MySQL lewat
    // DEFAULT CURRENT_TIMESTAMP memakai timezone server MySQL — kalau
    // PHP punya setting timezone yang berbeda (mis. PHP di UTC, MySQL di
    // WIB), date() akan menghasilkan jam yang beda dari yang tersimpan.
    // Itu sebabnya pengirim sempat melihat jam yang salah pada pesannya
    // sendiri, sementara lawan bicara (yang datanya diambil dari kolom DB
    // apa adanya lewat query GET) melihat jam yang benar.
    $waktu_stmt = $pdo->prepare('SELECT dibuat_pada FROM pesan WHERE id = ?');
    $waktu_stmt->execute([$new_id]);
    $dibuat_pada = $waktu_stmt->fetchColumn() ?: date('Y-m-d H:i:s');

    // Kirim notifikasi ke lawan bicara (pembeli atau penjual)
    $penerima_id = ($mhs['id'] == $pesanan['pembeli_id'])
        ? $pesanan['penjual_id']
        : $pesanan['pembeli_id'];
    try {
        $sql_notif = <<<SQL
            INSERT INTO notifikasi (penerima_id, pengirim_id, pesanan_id, buku_id, tipe, pesan)
            SELECT ?, ?, p.id, p.buku_id, 'pesan_baru',
                   CONCAT(?, ': ', SUBSTRING(?, 1, 80))
            FROM pesanan p WHERE p.id = ?
SQL;
        $pdo->prepare($sql_notif)
            ->execute([$penerima_id, $mhs['id'], $mhs['nama_lengkap'], $isi, $pesanan_id]);
    } catch (Exception $e) { /* silent - notifikasi tidak kritis */ }

    http_response_code(201);
    echo json_encode([
        'success'    => true,
        'id'         => $new_id,
        'isi'        => $isi,
        'pengirim_id'=> $mhs['id'],
        'nama_pengirim' => $mhs['nama_lengkap'],
        'dibuat_pada'   => $dibuat_pada,
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method tidak diizinkan.']);
