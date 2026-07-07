<?php
// api/events.php
// ════════════════════════════════════════════════════════════════
// Endpoint realtime pakai Server-Sent Events (SSE).
//
// Kenapa SSE, bukan WebSocket? YamaShelf sengaja PHP Native + tanpa
// framework/daemon tambahan supaya tetap jalan di shared hosting biasa
// (cPanel dkk yang nggak ngizinin proses Node/PHP yang nyala terus-
// terusan). SSE cukup pakai koneksi HTTP biasa yang ditahan lebih lama
// dari 1 request-response normal, jadi kompatibel di semua hosting
// yang bisa jalanin PHP — tapi tetap kasih efek "push" asli: begitu
// ada data baru di database, event langsung dikirim ke browser TANPA
// browser perlu nembak ulang request tiap beberapa detik (apalagi
// nunggu user refresh manual).
//
// Alurnya: browser buka koneksi ke sini lewat EventSource, koneksi ini
// ditahan sambil loop ngecek database tiap 1 detik. Begitu ada
// perubahan (notifikasi baru / daftar chat berubah / pesan baru masuk
// di percakapan yang sedang dibuka), langsung di-flush ke browser lewat
// event SSE. Setelah ~50 detik (biar aman di bawah limit eksekusi PHP
// kebanyakan shared hosting), koneksi ditutup rapi dan browser otomatis
// nyambung ulang (di-handle manual di sisi client, lihat main.js) —
// jadi dari sudut pandang user, terasa terus "hidup".
// ════════════════════════════════════════════════════════════════

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/chat_helpers.php';

// PENTING: includes/db.php sudah lebih dulu melakukan ob_start() (dipakai
// endpoint JSON biasa buat "menangkap" warning/notice sebelum respons
// dikirim). Untuk SSE, header HARUS dikirim dulu SEBELUM buffer apapun
// dibuang, supaya PHP tidak keburu menganggap body sudah terkirim (yang
// akan membuat header() gagal dengan "headers already sent"). Karena itu
// urutannya: set header dulu, baru bersihkan buffer pakai ob_end_clean()
// (buang diam-diam, BUKAN ob_end_flush() yang ikut mengirim isinya).
header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache, no-store');
header('Connection: keep-alive');
header('X-Accel-Buffering: no'); // biar nginx (kalau ada di depan) nggak nge-buffer
header('Access-Control-Allow-Origin: *');

ini_set('zlib.output_compression', '0');
ini_set('output_buffering', 'off');
ini_set('implicit_flush', '1');
while (ob_get_level() > 0) { ob_end_clean(); }

// EventSource bawaan browser TIDAK bisa mengirim header Authorization
// custom, jadi terima token lewat query string sebagai jalur utama,
// dengan header Bearer sebagai fallback (mis. dites lewat curl/Postman).
$token = trim($_GET['token'] ?? '');
if ($token === '') {
    $token = ambil_token_dari_header() ?? '';
}
$mhs = $token !== '' ? cek_sesi($token) : null;

function kirim_event(string $nama, array $data): void {
    echo "event: $nama\n";
    echo 'data: ' . json_encode($data) . "\n\n";
    @flush();
}

if (!$mhs) {
    http_response_code(401);
    kirim_event('auth_error', ['error' => 'Token tidak valid atau sudah habis.']);
    exit;
}

$pdo = get_db();

$pesanan_id = isset($_GET['pesanan_id']) ? (int)$_GET['pesanan_id'] : 0;
$sejak      = isset($_GET['sejak']) ? (int)$_GET['sejak'] : 0;

// Validasi akses ke percakapan (kalau pesanan_id diberikan) — sama
// seperti pengecekan di api/chat.php. Kalau nggak berhak, abaikan
// saja scope pesanan-nya (tetap kirim notif & chatlist seperti biasa).
if ($pesanan_id) {
    $cek = $pdo->prepare('
        SELECT p.pembeli_id, b.penjual_id
        FROM pesanan p JOIN buku b ON b.id = p.buku_id
        WHERE p.id = ?
    ');
    $cek->execute([$pesanan_id]);
    $pesanan = $cek->fetch();
    $berhak = $pesanan && (
        $pesanan['pembeli_id'] == $mhs['id'] ||
        $pesanan['penjual_id'] == $mhs['id'] ||
        $mhs['role'] === 'admin'
    );
    if (!$berhak) $pesanan_id = 0;
}

set_time_limit(0);
ignore_user_abort(false);

$last_notif_fp    = null;
$last_chatlist_fp = null;
$notif_ditandai   = false;
$mulai            = time();
$batas_detik      = 50; // tutup koneksi sebelum kena limit eksekusi PHP di hosting
$loop_ke          = 0;

while (true) {
    if (connection_aborted()) break;
    if ((time() - $mulai) >= $batas_detik) break;

    // 1) Badge lonceng notifikasi (pesanan masuk/dibatalkan/selesai/pesan baru)
    $fp = fingerprint_notif($pdo, (int)$mhs['id']);
    if ($fp !== $last_notif_fp) {
        $last_notif_fp = $fp;
        kirim_event('notif', ['belum_dibaca' => ambil_notif_count($pdo, (int)$mhs['id'])]);
    }

    // 2) Sidebar daftar chat + badge total pesan belum dibaca di navbar
    $fp2 = fingerprint_chatlist($pdo, (int)$mhs['id']);
    if ($fp2 !== $last_chatlist_fp) {
        $last_chatlist_fp = $fp2;
        kirim_event('chatlist', ['data' => ambil_daftar_chat($pdo, $mhs)]);
    }

    // 3) Pesan baru pada percakapan yang sedang dibuka user ini
    if ($pesanan_id) {
        if (!$notif_ditandai) {
            try {
                $pdo->prepare('
                    UPDATE notifikasi SET sudah_dibaca = 1
                     WHERE pesanan_id = ? AND penerima_id = ?
                       AND tipe = "pesan_baru" AND sudah_dibaca = 0
                ')->execute([$pesanan_id, $mhs['id']]);
            } catch (Exception $e) { /* silent */ }
            $notif_ditandai = true;
        }

        $pesan_baru = ambil_pesan_sejak($pdo, $pesanan_id, $sejak);
        if ($pesan_baru) {
            foreach ($pesan_baru as $p) {
                kirim_event('message', $p);
                $sejak = (int)$p['id'];
            }
            // Pesan baru langsung "terlihat" karena percakapannya sedang
            // dibuka -> tandai lagi biar badge belum-dibaca ikut hilang
            // seketika, bukan nunggu loop notif berikutnya.
            try {
                $pdo->prepare('
                    UPDATE notifikasi SET sudah_dibaca = 1
                     WHERE pesanan_id = ? AND penerima_id = ?
                       AND tipe = "pesan_baru" AND sudah_dibaca = 0
                ')->execute([$pesanan_id, $mhs['id']]);
            } catch (Exception $e) { /* silent */ }
        }
    }

    // Komentar SSE (diawali ":") berfungsi sebagai keep-alive — bikin
    // proxy/load balancer di tengah jalan nggak mutus koneksi karena
    // dianggap idle, dan juga memicu flush tiap detik.
    echo ": ping $loop_ke\n\n";
    @flush();
    $loop_ke++;

    sleep(1);
}

// Tutup rapi: kasih tahu client supaya langsung nyambung ulang sendiri
// (lihat listener 'bye' di main.js) — bedanya dengan koneksi putus
// karena error, di sini transisinya mulus tanpa delay retry yang lama.
kirim_event('bye', []);
