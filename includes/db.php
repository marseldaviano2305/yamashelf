<?php
// includes/db.php
// Koneksi PDO ke database MySQL

// Samakan timezone PHP dengan asumsi timezone server MySQL (WIB).
// Tanpa ini, date()/time() di PHP bisa memakai timezone default yang
// berbeda dari MySQL (mis. UTC), menyebabkan jam yang dihitung PHP
// meleset dari jam yang benar-benar tersimpan di database.
date_default_timezone_set('Asia/Jakarta');

// ── Pelindung output API: pastikan respons SELALU JSON valid ────
// Tanpa ini, satu PHP warning/notice (mis. undefined array key,
// undefined variable, dll) akan tercetak sebagai HTML SEBELUM
// json_encode() dipanggil, sehingga respons jadi "<br />...json"
// dan gagal di-parse oleh frontend (error "Unexpected token '<'").
// Solusinya: sembunyikan error dari output, catat ke log server,
// dan tangkap fatal error supaya tetap balas JSON yang valid.
if (!defined('PB_API_BOOTSTRAP')) {
    define('PB_API_BOOTSTRAP', true);

    ini_set('display_errors', '0');   // jangan pernah cetak error ke output
    ini_set('log_errors', '1');       // tapi tetap catat ke error log server
    error_reporting(E_ALL);

    // Tampung semua output supaya bisa "dibersihkan" kalau ada
    // teks nyasar (warning, notice, dll) sebelum JSON dikirim.
    ob_start();

    // Warning/Notice/Deprecated: catat ke log, JANGAN hentikan eksekusi
    // dan JANGAN biarkan PHP mencetaknya sendiri ke output.
    set_error_handler(function ($errno, $errstr, $errfile, $errline) {
        error_log("PHP[$errno]: $errstr in $errfile on line $errline");
        return true; // true = jangan jalankan error handler bawaan PHP
    });

    // Fatal error / exception yang tidak tertangkap: pastikan respons
    // akhir tetap JSON valid, bukan halaman error HTML PHP.
    register_shutdown_function(function () {
        $err = error_get_last();
        if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            if (ob_get_length() !== false) ob_clean(); // buang output HTML error yang mungkin sudah tercetak
            if (!headers_sent()) {
                header('Content-Type: application/json');
                http_response_code(500);
            }
            error_log('FATAL: ' . $err['message'] . ' in ' . $err['file'] . ' on line ' . $err['line']);
            echo json_encode([
                'error' => 'Terjadi kesalahan pada server. Silakan coba lagi.',
            ]);
        }
        if (ob_get_length() !== false) ob_end_flush();
    });
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'pustaka_bekas');
define('DB_USER', 'root');      // ganti sesuai konfigurasi server
define('DB_PASS', '');          // ganti sesuai konfigurasi server
define('DB_CHARSET', 'utf8mb4');

function get_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Koneksi database gagal: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}
