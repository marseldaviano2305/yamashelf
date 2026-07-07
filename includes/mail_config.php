<?php
// includes/mail_config.php
// Konfigurasi pengiriman email untuk YamaShelf.
//
// ── MODE DEV (default) ─────────────────────────────────────────
// Kalau SMTP_HOST dikosongkan (''), sistem TIDAK mencoba kirim email
// asli. Sebagai gantinya, isi email (termasuk link reset password)
// ditulis ke file log lokal supaya kamu tetap bisa testing di
// localhost/XAMPP tanpa perlu akun SMTP:
//   -> storage/dev-emails/  (satu file .html per email, & entri di dev-emails.log)
//
// ── MODE PRODUKSI ───────────────────────────────────────────────
// Isi SMTP_HOST, SMTP_USER, SMTP_PASS di bawah untuk mengirim email
// sungguhan. Contoh paling gampang buat testing: Mailtrap.io (gratis,
// khusus buat sandbox testing, email tidak benar-benar terkirim ke
// inbox asli — cocok untuk skripsi/tugas). Untuk produksi beneran,
// bisa pakai Gmail SMTP dengan App Password, atau layanan seperti
// Brevo/SendGrid/Mailgun.
//
// Gmail SMTP (contoh):
//   SMTP_HOST = smtp.gmail.com
//   SMTP_PORT = 587
//   SMTP_USER = akun-kamu@gmail.com
//   SMTP_PASS = App Password 16 digit (BUKAN password akun biasa!)
//               Buat di: https://myaccount.google.com/apppasswords
//               (Akun Google harus sudah aktifkan 2-Step Verification dulu)

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'yamashelf23@gmail.com');
define('SMTP_PASS', 'goiiqxfqfphsronf');
define('SMTP_FROM_EMAIL', 'yamashelf23@gmail.com');  
define('SMTP_FROM_NAME', 'yamashelf');