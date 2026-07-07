<?php
require_once __DIR__ . '/../includes/db.php';

$pdo = get_db();

// ── Kategori sesuai 7 Prodi Yatsi Madani ──────────────────
$daftar_kategori = [
    'bisnis-digital'  => 'Bisnis Digital',
    'ilmu-komputer'   => 'Ilmu Komputer',
    'keperawatan'     => 'Ilmu Keperawatan',
    'gizi'            => 'Gizi & Nutrisi',
    'kewirausahaan'   => 'Kewirausahaan',
    'kebidanan'       => 'Kebidanan',
    'ners'            => 'Ners / Profesi Ners',
    'umum'            => 'Pengembangan Diri & Umum',
];

$daftar_kondisi = [
    'sangat_baik' => 'Sangat Baik',
    'baik'        => 'Baik',
    'cukup'       => 'Cukup',
];

// ── 7 Program Studi resmi Yatsi Madani ──────────────────────
$daftar_prodi = [
    'Bisnis Digital',
    'Ilmu Komputer',
    'Ilmu Keperawatan',
    'Gizi',
    'Kewirausahaan',
    'Kebidanan',
    'Ners',
];

// ── Ambil semua buku tersedia dari database ──────────────────
$stmt = $pdo->query('
    SELECT
        b.id,
        b.judul,
        b.penulis,
        b.kondisi,
        b.tahun_cetak   AS tahun,
        b.harga,
        b.harga_asli,
        b.deskripsi,
        b.rak,
        b.warna_cover   AS warna,
        b.stok,
        k.slug          AS kategori,
        m.nama_lengkap  AS penjual,
        m.prodi         AS prodi_penjual,
        m.no_whatsapp   AS wa_penjual,
        (SELECT nama_file FROM foto_buku
         WHERE buku_id = b.id ORDER BY urutan LIMIT 1) AS foto_utama
    FROM buku b
    JOIN kategori k  ON b.kategori_id = k.id
    JOIN mahasiswa m ON b.penjual_id  = m.id
    WHERE b.status = "tersedia"
    ORDER BY b.dibuat_pada DESC
');
$daftar_buku = $stmt->fetchAll();

// ── Helper: cari buku berdasarkan id ────────────────────────
function cari_buku_by_id(int $id, array $list): ?array {
    foreach ($list as $b) {
        if ((int)$b['id'] === $id) return $b;
    }
    return null;
}

// ── Helper: cari satu buku langsung dari DB (untuk detail) ──
// Catatan: sengaja mengizinkan status 'terjual' (bukan cuma 'tersedia')
// supaya halaman detail buku yang stoknya sudah habis tetap bisa dibuka
// dan menampilkan badge "STOK HABIS" — bukan malah "Buku tidak ditemukan".
// Status 'menunggu_validasi' dan 'ditarik' tetap disembunyikan dari publik.
function ambil_buku_by_id(int $id): ?array {
    $pdo  = get_db();
    $stmt = $pdo->prepare('
        SELECT
            b.id, b.judul, b.penulis, b.kondisi,
            b.tahun_cetak AS tahun, b.harga, b.harga_asli,
            b.deskripsi, b.rak, b.warna_cover AS warna, b.stok,
            b.status,
            k.slug         AS kategori,
            m.id           AS penjual_id,
            m.nama_lengkap AS penjual,
            m.prodi        AS prodi_penjual,
            m.no_whatsapp  AS wa_penjual
        FROM buku b
        JOIN kategori k  ON b.kategori_id = k.id
        JOIN mahasiswa m ON b.penjual_id  = m.id
        WHERE b.id = ? AND b.status IN ("tersedia", "terjual")
    ');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

// ── Helper: foto-foto satu buku ──────────────────────────────
function ambil_foto_buku(int $buku_id): array {
    $stmt = get_db()->prepare(
        'SELECT nama_file FROM foto_buku WHERE buku_id = ? ORDER BY urutan'
    );
    $stmt->execute([$buku_id]);
    return array_column($stmt->fetchAll(), 'nama_file');
}

// ── Helper: format rupiah ────────────────────────────────────
function format_rupiah(int $angka): string {
    return 'Rp' . number_format($angka, 0, ',', '.');
}
