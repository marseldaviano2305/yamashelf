<?php
$base_url    = '.';
$current_page = 'katalog';
require __DIR__ . '/data/buku.php';  

$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$buku = $id ? ambil_buku_by_id($id) : null;

if (!$buku) {
    $page_title = 'Buku Tidak Ditemukan';
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/includes/navbar.php';
    echo '<section class="section"><div class="container empty-state">
          <div class="ico"><svg width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><path d="M4 19V6a2 2 0 012-2h13a1 1 0 011 1v13"/><path d="M4 19a1 1 0 001 1h14"/><path d="M8 6v12"/></svg></div>
          <h2 style="font-family:var(--font-display);">Buku tidak ditemukan</h2>
          <p>Buku yang kamu cari mungkin sudah terjual atau tautannya salah.</p>
          <a class="btn btn-dark" href="katalog.php" style="margin-top:14px;">Kembali ke Katalog</a>
          </div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$page_title   = $buku['judul'];
$hemat_persen = $buku['harga_asli']
    ? round((($buku['harga_asli'] - $buku['harga']) / $buku['harga_asli']) * 100)
    : 0;

// Foto-foto buku
$foto_list = ambil_foto_buku($id);

// Rekomendasi: buku lain dari prodi penjual yang sama ATAU kategori yang sama
$rek_stmt = $pdo->prepare('
    SELECT b.id, b.judul, b.penulis, b.harga, b.harga_asli, b.kondisi,
           b.rak, b.warna_cover AS warna, b.stok, k.slug AS kategori,
           m.prodi AS prodi_penjual,
           (SELECT nama_file FROM foto_buku WHERE buku_id = b.id ORDER BY urutan LIMIT 1) AS foto_utama
    FROM buku b
    JOIN kategori k  ON b.kategori_id = k.id
    JOIN mahasiswa m ON b.penjual_id  = m.id
    WHERE (k.slug = ? OR m.prodi = ?)
      AND b.id != ?
      AND b.status = "tersedia"
    ORDER BY RAND() LIMIT 3
');
$rek_stmt->execute([$buku['kategori'], $buku['prodi_penjual'], $id]);
$rekomendasi = $rek_stmt->fetchAll();

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="page-header">
  <div class="container">
    <span class="breadcrumb">
      <a href="index.php">Beranda</a> /
      <a href="katalog.php">Katalog</a> /
      <a href="katalog.php?prodi=<?= urlencode($buku['prodi_penjual']) ?>"><?= htmlspecialchars($buku['prodi_penjual']) ?></a> /
      <?= htmlspecialchars($buku['judul']) ?>
    </span>
    <h1><?= htmlspecialchars($buku['judul']) ?></h1>
    <p>Kategori <?= htmlspecialchars($daftar_kategori[$buku['kategori']] ?? $buku['kategori']) ?> · Rak <?= htmlspecialchars($buku['rak'] ?? '-') ?></p>
  </div>
</section>

<section class="section">
  <div class="container detail-layout">

    <div>
      <?php if (!empty($foto_list)): ?>
        <div style="display:flex;flex-direction:column;gap:10px;">
          <?php foreach ($foto_list as $foto): ?>
            <img src="uploads/buku/<?= htmlspecialchars($foto) ?>"
                 alt="Foto <?= htmlspecialchars($buku['judul']) ?>"
                 style="width:100%;border-radius:10px;object-fit:cover;max-height:400px;
                        box-shadow:0 4px 16px rgba(0,0,0,.15);">
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="cover-besar" style="background:<?= htmlspecialchars($buku['warna']) ?>;">
          <?= htmlspecialchars($buku['judul']) ?>
          <span class="tahun">CETAKAN <?= $buku['tahun'] ?></span>
        </div>
      <?php endif; ?>
    </div>

    <div>
      <span class="penulis" style="font-size:1rem;color:#515A6B;">oleh <?= htmlspecialchars($buku['penulis']) ?></span>

      <div class="detail-kondisi-row">
        <span class="tag merah">Kondisi: <?= htmlspecialchars($daftar_kondisi[$buku['kondisi']]) ?></span>
        <?php
        $stok_val   = (int)$buku['stok'];
        $is_habis   = ($buku['status'] === 'terjual' || $stok_val === 0);
        $is_rendah  = (!$is_habis && $stok_val <= 2);
        $pct_bar    = min(100, ($stok_val / 20) * 100);
        $bar_color  = $is_habis ? '#C92A2A' : ($is_rendah ? '#F2A93B' : '#15315C');
        $tag_bg     = $is_habis ? '#C92A2A22' : ($is_rendah ? '#F2A93B22' : '#15315C22');
        $tag_color  = $is_habis ? '#C92A2A'   : ($is_rendah ? '#F2A93B'   : '#15315C');
        ?>
        <span class="tag" style="background:<?= $tag_bg ?>;color:<?= $tag_color ?>;
              border:1px solid <?= $tag_color ?>33;font-weight:600;">
          <?php if ($is_habis): ?>
            ⚠ STOK HABIS
          <?php elseif ($is_rendah): ?>
            ⚡ SISA <?= $stok_val ?> EKSEMPLAR
          <?php else: ?>
            ✓ STOK: <?= $stok_val ?> EKSEMPLAR
          <?php endif; ?>
        </span>

        <!-- Bar stok visual -->
        <?php if (!$is_habis): ?>
        <div class="stok-bar-wrap" style="max-width:220px;">
          <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
            <span style="font-family:'IBM Plex Mono',monospace;font-size:.65rem;color:#7C8696;letter-spacing:.05em;">KETERSEDIAAN</span>
            <span style="font-family:'IBM Plex Mono',monospace;font-size:.65rem;font-weight:600;color:<?= $bar_color ?>;"><?= $stok_val ?>/20 eks</span>
          </div>
          <div class="stok-bar-track">
            <div class="stok-bar-fill" style="width:<?= $pct_bar ?>%;background:<?= $bar_color ?>;"></div>
          </div>
        </div>
        <?php endif; ?>
        <span class="tag">Tahun Cetak <?= $buku['tahun'] ?></span>
      </div>

      <div class="detail-harga">
        <span class="harga"><?= format_rupiah($buku['harga']) ?></span>
        <?php if ($buku['harga_asli']): ?>
          <span class="harga-asli"><?= format_rupiah($buku['harga_asli']) ?></span>
          <?php if ($hemat_persen > 0): ?>
            <span class="hemat">HEMAT <?= $hemat_persen ?>%</span>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <p style="max-width:560px;color:#2E3645;"><?= htmlspecialchars($buku['deskripsi']) ?></p>

      <table class="info-table">
        <tr>
          <td>Penjual</td>
          <td>
            <?= htmlspecialchars($buku['penjual']) ?>
            &mdash;
            <a href="katalog.php?prodi=<?= urlencode($buku['prodi_penjual']) ?>" style="color:inherit;text-decoration:underline;">
              <?= htmlspecialchars($buku['prodi_penjual']) ?>
            </a>
          </td>
        </tr>
        <tr><td>Kategori</td><td><?= htmlspecialchars($daftar_kategori[$buku['kategori']] ?? '-') ?></td></tr>
        <tr><td>Nomor Rak Katalog</td><td><?= htmlspecialchars($buku['rak'] ?? '-') ?></td></tr>
        <tr><td>WhatsApp Penjual</td><td>
          <a href="https://wa.me/<?= preg_replace('/\D/', '', $buku['wa_penjual']) ?>" target="_blank" rel="noopener">
            <?= htmlspecialchars($buku['wa_penjual']) ?>
          </a>
        </td></tr>
        <tr><td>Metode Serah Terima</td><td>COD di area kampus / titip kampus</td></tr>
      </table>

      <div class="detail-actions" data-anim="">
        <?php if ($is_habis ?? false): ?>
        <button type="button" class="btn" disabled
          style="background:#D7DEE8;color:#7C8696;cursor:not-allowed;border-color:#D7DEE8;">
          Stok Habis
        </button>
        <?php else: ?>
        <button type="button" class="btn btn-primary"
          onclick="tambahKeranjang(<?= $buku['id'] ?>, '<?= htmlspecialchars($buku['judul'], ENT_QUOTES) ?>', <?= $buku['harga'] ?>, '<?= htmlspecialchars($buku['warna']) ?>')">
          + Tambah ke Keranjang
        </button>
        <?php endif; ?>
        <a class="btn btn-dark" href="keranjang.php" id="btnBeliSekarang">Beli Sekarang</a>
      </div>
    </div>

  </div>
</section>

<?php if (!empty($rekomendasi)): ?>
<section class="section perforated" style="padding-top:48px;">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow">Masih Satu Rak</span>
        <h2>Buku Lain dari Prodi <?= htmlspecialchars($buku['prodi_penjual']) ?></h2>
      </div>
      <a class="btn btn-dark btn-sm" href="katalog.php?prodi=<?= urlencode($buku['prodi_penjual']) ?>">Lihat Semua</a>
    </div>
    <div class="buku-grid">
      <?php foreach ($rekomendasi as $b): ?>
        <div class="buku-card">
          <span class="stamp"><?= htmlspecialchars($daftar_kondisi[$b['kondisi']]) ?><br>STOK <?= $b['stok'] ?></span>
          <div class="buku-cover" style="background:<?= htmlspecialchars($b['warna']) ?>;">
              <?php if (!empty($b['foto_utama'])): ?>
                <img src="uploads/buku/<?= htmlspecialchars($b['foto_utama']) ?>"
                     alt="<?= htmlspecialchars($b['judul']) ?>"
                     style="width:100%;height:100%;object-fit:cover;display:block;">
              <?php else: ?>
                <span style="padding:8px;text-align:center;"><?= htmlspecialchars($b['judul']) ?></span>
              <?php endif; ?>
            </div>
          <div class="buku-body">
            <span class="rak">RAK <?= htmlspecialchars($b['rak'] ?? '-') ?> · <?= htmlspecialchars($b['prodi_penjual']) ?></span>
            <h3><?= htmlspecialchars($b['judul']) ?></h3>
            <span class="penulis">oleh <?= htmlspecialchars($b['penulis']) ?></span>
            <div class="harga-row">
              <span class="harga"><?= format_rupiah($b['harga']) ?></span>
              <?php if ($b['harga_asli']): ?><span class="harga-asli"><?= format_rupiah($b['harga_asli']) ?></span><?php endif; ?>
            </div>
          </div>
          <div class="buku-footer">
            <a class="lihat" href="detail-buku.php?id=<?= $b['id'] ?>">Lihat</a>
            <button type="button" class="tambah"
              onclick="tambahKeranjang(<?= $b['id'] ?>, '<?= htmlspecialchars($b['judul'], ENT_QUOTES) ?>', <?= $b['harga'] ?>, '<?= htmlspecialchars($b['warna']) ?>')">
              + Keranjang
            </button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
