<?php
// includes/mailer.php
// Helper pengiriman email terpusat. Menggantikan mail() bawaan PHP
// (yang di XAMPP/localhost hampir selalu gagal diam-diam karena tidak
// ada mail server terkonfigurasi) dengan PHPMailer + SMTP.
//
// Kalau SMTP belum dikonfigurasi (lihat includes/mail_config.php),
// email otomatis ditulis ke storage/dev-emails/ supaya tetap bisa
// dites di localhost tanpa akun SMTP asli.

require_once __DIR__ . '/mail_config.php';
require_once __DIR__ . '/libs/psr-log/LoggerInterface.php';
require_once __DIR__ . '/libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/libs/PHPMailer/src/OAuthTokenProvider.php';
require_once __DIR__ . '/libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/libs/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

/**
 * Kirim email. Return true kalau terkirim (atau berhasil ditulis ke
 * log dev), false kalau gagal total. Tidak pernah melempar exception
 * ke pemanggil — error dicatat via error_log().
 *
 * $replyTo/$replyToNama opsional: kalau diisi, email yang diterima
 * bisa langsung di-"Reply" dan otomatis terkirim ke alamat itu
 * (dipakai form kontak, supaya admin bisa balas langsung ke pengirim).
 */
function kirim_email(string $to, string $toNama, string $subject, string $bodyText, ?string $replyTo = null, ?string $replyToNama = null): bool {
    // ── MODE DEV: SMTP belum dikonfigurasi ──────────────────────
    if (SMTP_HOST === '') {
        return simpan_email_dev($to, $subject, $bodyText);
    }

    // ── MODE PRODUKSI: kirim via SMTP ───────────────────────────
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        // Buang spasi kalau App Password Gmail di-copas dengan format "abcd efgh ijkl mnop"
        // (Google menampilkannya pakai spasi biar gampang dibaca, tapi harus rapat saat dipakai).
        $mail->Password   = str_replace(' ', '', SMTP_PASS);
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to, $toNama);
        if ($replyTo) {
            $mail->addReplyTo($replyTo, $replyToNama ?? '');
        }

        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body    = $bodyText;

        $mail->send();
        return true;
    } catch (PHPMailerException $e) {
        $errInfo = $mail->ErrorInfo;
        error_log('Gagal kirim email ke ' . $to . ': ' . $errInfo);
        // Fallback: tetap simpan ke log dev + alasan gagalnya, supaya
        // gampang didiagnosis tanpa perlu cari PHP error log.
        simpan_email_dev($to, $subject, $bodyText, $errInfo);
        return false;
    }
}

/**
 * Simpan email ke file lokal (mode dev) — dipakai kalau SMTP belum
 * dikonfigurasi, atau sebagai fallback kalau pengiriman SMTP gagal.
 * $errorSmtp diisi kalau ini dipanggil sebagai fallback dari kegagalan
 * SMTP asli (bukan mode dev murni), supaya penyebabnya kelihatan.
 */
function simpan_email_dev(string $to, string $subject, string $bodyText, ?string $errorSmtp = null): bool {
    $dir = __DIR__ . '/../storage/dev-emails';
    if (!is_dir($dir)) @mkdir($dir, 0777, true);

    $waktu    = date('Y-m-d_H-i-s');
    $filename = $dir . '/' . $waktu . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $to) . '.txt';

    $isi = "Kepada : $to\r\nSubjek : $subject\r\nWaktu  : " . date('Y-m-d H:i:s') . "\r\n";
    if ($errorSmtp) {
        $isi .= "\r\n⚠ PENGIRIMAN SMTP GAGAL — email ini TIDAK terkirim ke inbox asli.\r\n"
              . "Alasan dari server SMTP: $errorSmtp\r\n";
    }
    $isi .= str_repeat('-', 50) . "\r\n\r\n" . $bodyText . "\r\n";

    @file_put_contents($filename, $isi);
    error_log("[DEV MAIL] Email ke $to disimpan di: $filename");
    return true;
}
