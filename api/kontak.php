<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/mailer.php';

// Semua pesan dari form Kontak (pertanyaan, laporan, saran, dll)
// dikirim ke satu alamat email admin ini.
const EMAIL_TUJUAN_KONTAK = 'yamashelf23@gmail.com';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method tidak diizinkan.']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];

$nama   = trim($body['nama']   ?? '');
$email  = trim($body['email']  ?? '');
$topik  = trim($body['topik']  ?? '');
$pesan  = trim($body['pesan']  ?? '');

if ($nama === '' || $email === '' || $topik === '' || $pesan === '') {
    http_response_code(422);
    echo json_encode(['error' => 'Semua field wajib diisi.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['error' => 'Format email tidak valid.']);
    exit;
}
// Batasi panjang pesan supaya tidak disalahgunakan untuk spam/flood.
if (mb_strlen($pesan) > 5000) {
    http_response_code(422);
    echo json_encode(['error' => 'Pesan terlalu panjang (maksimal 5000 karakter).']);
    exit;
}

$subjek = '[Kontak YamaShelf] ' . $topik . ' — dari ' . $nama;
$isi    = "Ada pesan baru masuk dari form Kontak YamaShelf.\r\n\r\n"
        . "Nama   : $nama\r\n"
        . "Email  : $email\r\n"
        . "Topik  : $topik\r\n"
        . str_repeat('-', 40) . "\r\n"
        . "$pesan\r\n"
        . str_repeat('-', 40) . "\r\n\r\n"
        . "Balas email ini langsung untuk merespons ke pengirim ($email).";

// Reply-To diarahkan ke email pengirim, supaya admin tinggal klik "Reply"
// di email client-nya untuk membalas langsung ke orang yang mengirim pesan.
$terkirim = kirim_email(EMAIL_TUJUAN_KONTAK, 'Admin YamaShelf', $subjek, $isi, $email, $nama);

if (!$terkirim) {
    error_log("Kontak: gagal kirim email SMTP dari $email, cek storage/dev-emails/ untuk salinan pesan.");
}

// Tetap balas sukses ke pengguna meski SMTP gagal — pesan sudah aman
// tersimpan di storage/dev-emails/ sebagai fallback (lihat includes/mailer.php),
// jadi tidak ada data yang hilang, dan pengguna tidak perlu tahu detail teknis ini.
echo json_encode(['success' => true, 'message' => 'Pesan berhasil dikirim. Terima kasih!']);
