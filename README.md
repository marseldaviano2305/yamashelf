# 🚀 YAMASHELF — Panduan Setup (Siap Pakai)

**Universitas Yatsi Madani · 7 Program Studi**

---

## Langkah 1 — Import Database

Buka terminal / CMD, jalankan:

```bash
mysql -u root -p < bukubekas_database.sql
```

Atau buka **phpMyAdmin** → Import → pilih file `bukubekas_database.sql`

> File SQL sudah mencakup: struktur tabel, 8 kategori buku (sesuai 7 prodi), dan data demo 16 buku + 8 akun mahasiswa.

---

## Langkah 2 — Konfigurasi Koneksi Database

Buka file `includes/db.php`, ubah baris berikut sesuai server kamu:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'pustaka_bekas');
define('DB_USER', 'root');
define('DB_PASS', '');
```

---

## Langkah 3 — Pastikan Folder Upload Bisa Ditulis

```bash
chmod 755 uploads/buku/
```

Di Windows (XAMPP/WAMP): pastikan folder `uploads/buku/` sudah ada — sudah disertakan dalam ZIP ini.

---

## Langkah 4 — Taruh di Folder Server

- **XAMPP** → salin seluruh folder ini ke `C:/xampp/htdocs/perpusma/`
- **WAMP**  → salin ke `C:/wamp64/www/perpusma/`
- **Linux** → salin ke `/var/www/html/perpusma/`

Lalu buka browser: `http://localhost/perpusma/`
