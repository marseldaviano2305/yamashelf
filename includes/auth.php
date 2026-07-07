<?php
// includes/auth.php
require_once __DIR__ . '/mailer.php';
// Helper autentikasi: register, login, cek sesi

require_once __DIR__ . '/db.php';

// ── 7 Program Studi resmi Universitas Yatsi Madani ───────────
const PRODI_VALID = [
    'Bisnis Digital',
    'Ilmu Komputer',
    'Ilmu Keperawatan',
    'Gizi',
    'Kewirausahaan',
    'Kebidanan',
    'Ners',
];

// ── Normalisasi nomor WhatsApp untuk pengecekan duplikat ─────
// Menyamakan variasi penulisan (spasi, strip, +62, 62xxx, 08xxx)
// supaya nomor yang sama nggak lolos didaftarkan dua kali cuma
// gara-gara beda format penulisan (mis. "0812..." vs "+62812...").
function normalisasi_no_wa(string $no): string {
    $n = preg_replace('/\D/', '', $no); // buang semua karakter selain angka
    if ($n !== '' && $n[0] === '0') {
        $n = '62' . substr($n, 1);
    }
    return $n;
}

// ── Daftarkan mahasiswa baru ─────────────────────────────────
function register_mahasiswa(array $data): array {
    $pdo = get_db();

    // Validasi prodi
    if (!in_array($data['prodi'], PRODI_VALID, true)) {
        return ['success' => false, 'message' => 'Program studi tidak valid. Pilih salah satu dari: ' . implode(', ', PRODI_VALID)];
    }

    // Validasi email belum terdaftar
    $cek = $pdo->prepare('SELECT id FROM mahasiswa WHERE email = ?');
    $cek->execute([$data['email']]);
    if ($cek->fetch()) {
        return ['success' => false, 'message' => 'Email sudah terdaftar.'];
    }

    // Validasi nomor WhatsApp belum dipakai akun lain (1 nomor = 1 akun).
    // Disaring dulu pakai 9 digit terakhir (cepat & pakai index LIKE),
    // baru dicocokkan presisi setelah dinormalisasi supaya beda format
    // penulisan tetap terdeteksi sebagai nomor yang sama.
    $wa_normal = normalisasi_no_wa($data['no_whatsapp']);
    $suffix    = substr($wa_normal, -9);
    if ($suffix !== '') {
        $cek_wa = $pdo->prepare("SELECT no_whatsapp FROM mahasiswa WHERE no_whatsapp LIKE CONCAT('%', ?)");
        $cek_wa->execute([$suffix]);
        foreach ($cek_wa->fetchAll() as $row) {
            if (normalisasi_no_wa($row['no_whatsapp']) === $wa_normal) {
                return ['success' => false, 'message' => 'Nomor WhatsApp ini sudah digunakan oleh akun lain.'];
            }
        }
    }

    $hash = password_hash($data['password'], PASSWORD_BCRYPT);
    $stmt = $pdo->prepare('
        INSERT INTO mahasiswa (nama_lengkap, email, no_whatsapp, prodi, angkatan, password_hash)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $data['nama_lengkap'],
        $data['email'],
        $data['no_whatsapp'],
        $data['prodi'],
        (int) $data['angkatan'],
        $hash,
    ]);

    return ['success' => true, 'message' => 'Akun berhasil dibuat.', 'id' => $pdo->lastInsertId()];
}

// ── Login: verifikasi email + password ──────────────────────
function login_mahasiswa(string $email, string $password): array {
    $pdo  = get_db();
    $stmt = $pdo->prepare('SELECT * FROM mahasiswa WHERE email = ? AND is_aktif = 1');
    $stmt->execute([$email]);
    $mhs  = $stmt->fetch();

    if (!$mhs || !password_verify($password, $mhs['password_hash'])) {
        return ['success' => false, 'message' => 'Email atau kata sandi salah.'];
    }

    // Buat token sesi (64 hex char)
    $token   = bin2hex(random_bytes(32));
    $expired = date('Y-m-d H:i:s', strtotime('+7 days'));
    $pdo->prepare('INSERT INTO sesi (token, mahasiswa_id, expired_pada) VALUES (?, ?, ?)')
        ->execute([$token, $mhs['id'], $expired]);

    unset($mhs['password_hash']);   // jangan kirim hash ke client
    return ['success' => true, 'token' => $token, 'mahasiswa' => $mhs];
}

// ── Cek token sesi dan kembalikan data mahasiswa ─────────────
function cek_sesi(string $token): ?array {
    $pdo  = get_db();
    $stmt = $pdo->prepare('
        SELECT m.* FROM sesi s
        JOIN mahasiswa m ON s.mahasiswa_id = m.id
        WHERE s.token = ? AND s.expired_pada > NOW() AND m.is_aktif = 1
    ');
    $stmt->execute([$token]);
    $mhs = $stmt->fetch();
    if (!$mhs) return null;
    unset($mhs['password_hash']);

    // Sliding session: selama user masih aktif memakai aplikasi,
    // perpanjang masa berlaku token +7 hari dari sekarang, supaya
    // tidak tiba-tiba logout di tengah pemakaian.
    $pdo->prepare('UPDATE sesi SET expired_pada = ? WHERE token = ?')
        ->execute([date('Y-m-d H:i:s', strtotime('+7 days')), $token]);

    return $mhs;
}

// ── Ambil token dari header Authorization: Bearer <token> ───
// Beberapa konfigurasi Apache/XAMPP/WAMP tidak meneruskan header
// Authorization ke $_SERVER['HTTP_AUTHORIZATION'], jadi kita cek
// beberapa sumber lain sebagai fallback agar tetap dapat token.
function ambil_token_dari_header(): ?string {
    $header = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    // Fallback: getallheaders() (case-insensitive, lebih bisa diandalkan
    // di sebagian konfigurasi Apache/PHP daripada $_SERVER langsung)
    if ($header === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $key => $value) {
            if (strtolower($key) === 'authorization') {
                $header = $value;
                break;
            }
        }
    }

    // Fallback terakhir: beberapa setup Apache + PHP-CGI/FastCGI
    // menyimpannya lewat fungsi apache_request_headers().
    if ($header === '' && function_exists('apache_request_headers')) {
        foreach (apache_request_headers() as $key => $value) {
            if (strtolower($key) === 'authorization') {
                $header = $value;
                break;
            }
        }
    }

    if ($header !== '' && preg_match('/Bearer\s+(\S+)/i', $header, $m)) {
        return $m[1];
    }
    return null;
}

// ── Middleware: wajib login, kembalikan data mahasiswa ───────
function wajib_login(): array {
    $token = ambil_token_dari_header();
    if (!$token) {
        http_response_code(401);
        die(json_encode(['error' => 'Token tidak ada. Silakan login.']));
    }
    $mhs = cek_sesi($token);
    if (!$mhs) {
        http_response_code(401);
        die(json_encode(['error' => 'Sesi tidak valid atau sudah habis.']));
    }
    return $mhs;
}

// ── Middleware: wajib login DAN role admin ───────────────────
function wajib_admin(): array {
    $mhs = wajib_login();
    if ($mhs['role'] !== 'admin') {
        http_response_code(403);
        die(json_encode(['error' => 'Khusus admin.']));
    }
    return $mhs;
}

// ── Logout: hapus token ──────────────────────────────────────
function logout(string $token): void {
    get_db()->prepare('DELETE FROM sesi WHERE token = ?')->execute([$token]);
}

// ── Kirim email link reset password ──────────────────────────
function kirim_reset_password(string $email): array {
    $pdo  = get_db();
    $stmt = $pdo->prepare('SELECT id, nama_lengkap FROM mahasiswa WHERE email = ? AND is_aktif = 1');
    $stmt->execute([$email]);
    $mhs  = $stmt->fetch();

    // Jika email tidak ditemukan, tetap balas sukses (keamanan: jangan bocorkan)
    if (!$mhs) {
        return ['success' => true, 'message' => 'Jika email terdaftar, link reset akan dikirim.'];
    }

    // Hapus token lama yang belum digunakan
    $pdo->prepare('DELETE FROM reset_password WHERE mahasiswa_id = ? AND digunakan = 0')
        ->execute([$mhs['id']]);

    // Buat token baru (64 hex char, berlaku 1 jam)
    $token   = bin2hex(random_bytes(32));
    $expired = date('Y-m-d H:i:s', strtotime('+1 hour'));
    $pdo->prepare('INSERT INTO reset_password (mahasiswa_id, token, expired_pada) VALUES (?, ?, ?)')
        ->execute([$mhs['id'], $token, $expired]);

    // Bangun URL reset
    $proto    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir      = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    $base_url = $proto . '://' . $host . str_replace('/api', '', $dir);
    $link     = $base_url . '/reset-password.php?token=' . urlencode($token);

    // Kirim email reset password
    $nama    = $mhs['nama_lengkap'];
    $subject = 'Reset Kata Sandi — YamaShelf';
    $pesan   = "Halo $nama,\r\n\r\n"
             . "Kami menerima permintaan reset kata sandi untuk akunmu di YamaShelf.\r\n\r\n"
             . "Klik link berikut untuk membuat kata sandi baru:\r\n$link\r\n\r\n"
             . "Link ini berlaku selama 1 jam. Jika kamu tidak meminta reset kata sandi, "
             . "abaikan email ini.\r\n\r\n"
             . "Salam,\r\nTim YamaShelf — Universitas Yatsi Madani";

    $terkirim = kirim_email($email, $nama, $subject, $pesan);
    if (!$terkirim) {
        error_log("Reset password: gagal kirim email SMTP ke $email, cek storage/dev-emails/ untuk salinan link.");
    }

    return ['success' => true, 'message' => 'Jika email terdaftar, link reset akan dikirim.'];
}

// ── Proses reset password dengan token ───────────────────────
function proses_reset_password(string $token, string $password_baru): array {
    $pdo  = get_db();
    $stmt = $pdo->prepare(
        'SELECT * FROM reset_password
         WHERE token = ? AND digunakan = 0 AND expired_pada > NOW()'
    );
    $stmt->execute([$token]);
    $row  = $stmt->fetch();

    if (!$row) {
        return ['success' => false, 'message' => 'Link reset tidak valid atau sudah kedaluwarsa.'];
    }

    // Update password
    $hash = password_hash($password_baru, PASSWORD_BCRYPT);
    $pdo->prepare('UPDATE mahasiswa SET password_hash = ? WHERE id = ?')
        ->execute([$hash, $row['mahasiswa_id']]);

    // Tandai token sudah digunakan
    $pdo->prepare('UPDATE reset_password SET digunakan = 1 WHERE id = ?')
        ->execute([$row['id']]);

    // Hapus semua sesi aktif user ini (paksa login ulang)
    $pdo->prepare('DELETE FROM sesi WHERE mahasiswa_id = ?')
        ->execute([$row['mahasiswa_id']]);

    return ['success' => true, 'message' => 'Kata sandi berhasil diubah. Silakan login.'];
}
