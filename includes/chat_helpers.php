<?php
// includes/chat_helpers.php
// Kumpulan fungsi query chat yang dipakai bareng oleh api/chat.php
// (mode polling lama, masih dipertahankan sebagai fallback) dan
// api/events.php (mode realtime/SSE yang baru). Dipisah ke sini biar
// query-nya cuma ditulis sekali dan kedua endpoint selalu konsisten.

// ── Daftar percakapan milik seorang mahasiswa (sidebar chat) ────
function ambil_daftar_chat(PDO $pdo, array $mhs): array {
    $stmt = $pdo->prepare('
        SELECT
            p.id AS pesanan_id, p.kode_pesanan, p.status, p.dibuat_pada AS pesanan_dibuat,
            b.judul, b.penjual_id,
            p.pembeli_id,
            mp.nama_lengkap AS nama_pembeli,
            ms.nama_lengkap AS nama_penjual,
            (SELECT c.isi FROM pesan c WHERE c.pesanan_id = p.id
                ORDER BY c.dibuat_pada DESC LIMIT 1)         AS pesan_terakhir,
            (SELECT c.dibuat_pada FROM pesan c WHERE c.pesanan_id = p.id
                ORDER BY c.dibuat_pada DESC LIMIT 1)         AS pesan_terakhir_pada,
            (SELECT c.pengirim_id FROM pesan c WHERE c.pesanan_id = p.id
                ORDER BY c.dibuat_pada DESC LIMIT 1)         AS pesan_terakhir_dari,
            (SELECT COUNT(*) FROM notifikasi n
                WHERE n.pesanan_id = p.id AND n.penerima_id = ?
                  AND n.tipe = "pesan_baru" AND n.sudah_dibaca = 0)  AS belum_dibaca
        FROM pesanan p
        JOIN buku b       ON b.id = p.buku_id
        JOIN mahasiswa mp ON mp.id = p.pembeli_id
        JOIN mahasiswa ms ON ms.id = b.penjual_id
        WHERE p.pembeli_id = ? OR b.penjual_id = ?
        ORDER BY COALESCE(
            (SELECT c.dibuat_pada FROM pesan c WHERE c.pesanan_id = p.id ORDER BY c.dibuat_pada DESC LIMIT 1),
            p.dibuat_pada
        ) DESC
    ');
    $stmt->execute([$mhs['id'], $mhs['id'], $mhs['id']]);
    $rows = $stmt->fetchAll();

    return array_map(function ($r) use ($mhs) {
        $saya_pembeli = ((int)$r['pembeli_id'] === (int)$mhs['id']);
        return [
            'pesanan_id'         => (int)$r['pesanan_id'],
            'kode_pesanan'       => $r['kode_pesanan'],
            'status'             => $r['status'],
            'judul'              => $r['judul'],
            'lawan_nama'         => $saya_pembeli ? $r['nama_penjual'] : $r['nama_pembeli'],
            'saya_pembeli'       => $saya_pembeli,
            'pesan_terakhir'     => $r['pesan_terakhir'],
            'pesan_terakhir_pada'=> $r['pesan_terakhir_pada'] ?: $r['pesanan_dibuat'],
            'pesan_terakhir_dari_saya' => $r['pesan_terakhir_dari'] !== null
                && (int)$r['pesan_terakhir_dari'] === (int)$mhs['id'],
            'belum_dibaca'       => (int)$r['belum_dibaca'],
        ];
    }, $rows);
}

// ── Pesan baru pada satu percakapan, sejak id tertentu ───────────
function ambil_pesan_sejak(PDO $pdo, int $pesanan_id, int $sejak): array {
    $stmt = $pdo->prepare('
        SELECT c.id, c.isi, c.dibuat_pada,
               m.id AS pengirim_id,
               m.nama_lengkap AS nama_pengirim
        FROM pesan c
        JOIN mahasiswa m ON m.id = c.pengirim_id
        WHERE c.pesanan_id = ? AND c.id > ?
        ORDER BY c.dibuat_pada ASC
        LIMIT 100
    ');
    $stmt->execute([$pesanan_id, $sejak]);
    return $stmt->fetchAll();
}

// ── Sidik jari ringkas kondisi notifikasi belum-dibaca milik user ──
// Dipakai loop SSE buat mendeteksi "ada perubahan atau tidak" tanpa
// harus ngirim payload penuh tiap detik — cukup bandingkan string ini.
function fingerprint_notif(PDO $pdo, int $uid): string {
    $s = $pdo->prepare('SELECT COUNT(*), COALESCE(MAX(id),0) FROM notifikasi WHERE penerima_id = ? AND sudah_dibaca = 0');
    $s->execute([$uid]);
    return implode(':', $s->fetch(PDO::FETCH_NUM));
}

function ambil_notif_count(PDO $pdo, int $uid): int {
    $s = $pdo->prepare('SELECT COUNT(*) FROM notifikasi WHERE penerima_id = ? AND sudah_dibaca = 0');
    $s->execute([$uid]);
    return (int)$s->fetchColumn();
}

// ── Sidik jari ringkas seluruh daftar chat milik user ────────────
function fingerprint_chatlist(PDO $pdo, int $uid): string {
    $s = $pdo->prepare('
        SELECT COALESCE(MAX(c.id),0), COALESCE(SUM(CASE WHEN n.id IS NOT NULL AND n.sudah_dibaca = 0 THEN 1 ELSE 0 END),0)
        FROM pesanan p
        JOIN buku b ON b.id = p.buku_id
        LEFT JOIN pesan c      ON c.pesanan_id = p.id
        LEFT JOIN notifikasi n ON n.pesanan_id = p.id AND n.penerima_id = ? AND n.tipe = "pesan_baru"
        WHERE p.pembeli_id = ? OR b.penjual_id = ?
    ');
    $s->execute([$uid, $uid, $uid]);
    return implode(':', $s->fetch(PDO::FETCH_NUM));
}
