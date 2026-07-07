<?php
$base_url    = '.';
$page_title  = 'Beranda';
$current_page = 'home';
require __DIR__ . '/data/buku.php';   

// Ambil 4 buku terbaru dari database
$stmt_unggulan = $pdo->query('
    SELECT b.id, b.judul, b.penulis, b.kondisi, b.harga, b.harga_asli,
           b.rak, b.warna_cover AS warna, b.stok,
           k.slug AS kategori,
           (SELECT nama_file FROM foto_buku WHERE buku_id = b.id ORDER BY urutan LIMIT 1) AS foto_utama
    FROM buku b
    JOIN kategori k ON b.kategori_id = k.id
    WHERE b.status = "tersedia"
    ORDER BY b.dibuat_pada DESC
    LIMIT 4
');
$buku_unggulan = $stmt_unggulan->fetchAll();

// Statistik live dari database
$stats = $pdo->query('
    SELECT
      (SELECT COUNT(*) FROM buku)                              AS total_buku,
      (SELECT COUNT(*) FROM mahasiswa WHERE role="mahasiswa")  AS total_mahasiswa,
      (SELECT COUNT(*) FROM kategori)                          AS total_kategori
')->fetch();

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<!-- ══════════════════ HERO ══════════════════ -->
<section class="hero hero--img">
  <div class="container hero-grid">
    <div class="hero-text">
      <span class="eyebrow ">Katalog Mahasiswa · Universitas Yatsi Madani</span>
      <h1 class="">Buku Lama, <span class="underline">Cerita Tetap Hidup.</span></h1>
      <p class="lead ">YamaShelf menghubungkan mahasiswa yang ingin melepas buku kuliahnya dengan mahasiswa lain yang sedang mencarinya — harga ramah kantong, kondisi jujur, langsung dari sesama mahasiswa.</p>

      <div class="search-card ">
        <input type="text" id="inputCari" placeholder="Cari judul, mata kuliah, atau penulis..."
               onkeydown="if(event.key==='Enter') cariBuku()">
        <button type="button" onclick="cariBuku()">CARI</button>
      </div>

      <div class="hero-actions ">
        <a class="btn btn-primary" href="katalog.php">Jelajahi Katalog</a>
        <a class="btn btn-dark" href="jual.php">Jual Bukumu</a>
      </div>
    </div>

    <div class="shelf ">
      <?php
        $judul_rak = ['Algoritma','Keperawatan','Bisnis Digital','Ilmu Gizi','Kewirausahaan','Kebidanan','Ners','Ilmu Komputer'];
        $warna_rak = ['#15315C','#15315C','#E8741A','#F2A93B','#15315C','#15315C','#E8741A','#F2A93B'];
        $tinggi_rak = [320, 280, 340, 260, 300, 350, 270, 290];
        foreach ($judul_rak as $i => $j):
      ?>
        <div class="spine" style="background:<?= $warna_rak[$i] ?>;height:<?= $tinggi_rak[$i] ?>px;animation-delay:<?= ($i * 0.07) ?>s;"><?= htmlspecialchars($j) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══════════════════ STATS STRIP ══════════════════ -->
<section class="stats-strip">
  <div class="container stats-row">
    <div data-anim="" data-delay="1">
      <div class="num" data-target="<?= (int)$stats['total_buku'] ?>" data-suffix="+"><?= number_format($stats['total_buku']) ?>+</div>
      <div class="label">Buku Terdaftar</div>
    </div>
    <div data-anim="" data-delay="2">
      <div class="num" data-target="<?= (int)$stats['total_mahasiswa'] ?>" data-suffix=""><?= number_format($stats['total_mahasiswa']) ?></div>
      <div class="label">Mahasiswa Aktif</div>
    </div>
    <div data-anim="" data-delay="3">
      <div class="num" data-target="7" data-suffix="">7</div>
      <div class="label">Program Studi</div>
    </div>
    <div data-anim="" data-delay="4">
      <div class="num" data-target="55" data-suffix="%">±55%</div>
      <div class="label">Rata-rata Hemat</div>
    </div>
  </div>
</section>

<!-- ══════════════════ KATEGORI ══════════════════ -->
<section class="section">
  <div class="container">
    <div class="section-head" data-anim="">
      <div>
        <span class="eyebrow">Telusuri Rak</span>
        <h2>Kategori per Program Studi</h2>
      </div>
      <p>Dikelompokkan berdasarkan 7 program studi Universitas Yatsi Madani, supaya kamu lebih cepat menemukan buku yang relevan.</p>
    </div>
    <div class="kategori-grid" data-stagger="">
      <a class="kategori-card " href="katalog.php?kategori=bisnis-digital">
        <span class="ico"><img src="assets/img/bisdig.png" alt="Bisnis Digital" class="kategori-img"></span>
        <span class="nama">Bisnis Digital</span>
      </a>
      <a class="kategori-card " href="katalog.php?kategori=ilmu-komputer">
        <span class="ico"><img src="assets/img/ilkom.png" alt="Ilmu Komputer" class="kategori-img"></span>
        <span class="nama">Ilmu Komputer</span>
      </a>
      <a class="kategori-card " href="katalog.php?kategori=keperawatan">
        <span class="ico"><img src="assets/img/ilmu_kesehatan.png" alt="Ilmu Keperawatan" class="kategori-img"></span>
        <span class="nama">Ilmu Keperawatan</span>
      </a>
      <a class="kategori-card " href="katalog.php?kategori=gizi">
        <span class="ico"><img src="assets/img/gizi.png" alt="Gizi & Nutrisi" class="kategori-img"></span>
        <span class="nama">Gizi &amp; Nutrisi</span>
      </a>
      <a class="kategori-card " href="katalog.php?kategori=kewirausahaan">
        <span class="ico"><img src="assets/img/kewirausahaan.png" alt="Kewirausahaan" class="kategori-img"></span>
        <span class="nama">Kewirausahaan</span>
      </a>
      <a class="kategori-card " href="katalog.php?kategori=kebidanan">
        <span class="ico"><img src="assets/img/kebidanan.png" alt="Kebidanan" class="kategori-img"></span>
        <span class="nama">Kebidanan</span>
      </a>
      <a class="kategori-card " href="katalog.php?kategori=ners">
        <span class="ico"><img src="assets/img/ners.png" alt="Ners / Profesi Ners" class="kategori-img"></span>
        <span class="nama">Ners / Profesi Ners</span>
      </a>
      <a class="kategori-card " href="katalog.php?kategori=umum">
        <span class="ico"><img src="assets/img/umum.png" alt="Umum" class="kategori-img"></span>
        <span class="nama">Umum</span>
      </a>
    </div>
  </div>
</section>

<!-- ══════════════════ BUKU UNGGULAN ══════════════════ -->
<section class="section perforated">
  <div class="container">
    <div class="section-head" data-anim="">
      <div>
        <span class="eyebrow">Baru Distempel</span>
        <h2>Buku Unggulan Minggu Ini</h2>
      </div>
      <a class="btn btn-dark btn-sm" href="katalog.php">Lihat Semua Katalog</a>
    </div>

    <?php if (empty($buku_unggulan)): ?>
      <div class="empty-state" data-anim="">
        <div class="ico"><svg width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg></div>
        <h3 style="font-family:var(--font-display);">Belum ada buku tersedia</h3>
        <p>Jadilah yang pertama menjual buku di YamaShelf!</p>
        <a class="btn btn-dark" href="jual.php" style="margin-top:14px;">Jual Buku Sekarang</a>
      </div>
    <?php else: ?>
      <div class="buku-grid" data-stagger="">
        <?php foreach ($buku_unggulan as $b): ?>
          <div class="buku-card book-card">
            <span class="stamp "><?= htmlspecialchars($daftar_kondisi[$b['kondisi']]) ?><br>STOK <?= $b['stok'] ?></span>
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
              <span class="rak">RAK <?= htmlspecialchars($b['rak'] ?? '-') ?> · <?= htmlspecialchars($daftar_kategori[$b['kategori']] ?? '') ?></span>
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
    <?php endif; ?>
  </div>
</section>

<!-- ══════════════════ CARA KERJA ══════════════════ -->
<section class="section" style="padding-top:0;">
  <div class="container">
    <div class="section-head" data-anim="">
      <div>
        <span class="eyebrow">Cara Kerja</span>
        <h2>Empat Langkah Sederhana</h2>
      </div>
    </div>
    <div class="langkah-row" data-stagger="">
      <div class="langkah-card ">
        <span class="tiket-no">NO. 01</span>
        <h4>Daftar Akun</h4>
        <p>Buat akun dengan email kampus, pilih salah satu dari 7 prodi Yatsi Madani, lengkapi nomor WhatsApp.</p>
      </div>
      <div class="langkah-card ">
        <span class="tiket-no">NO. 02</span>
        <h4>Cari atau Unggah</h4>
        <p>Telusuri katalog per prodi untuk membeli, atau unggah foto bukumu sendiri untuk menjual.</p>
      </div>
      <div class="langkah-card ">
        <span class="tiket-no">NO. 03</span>
        <h4>Sepakati Transaksi</h4>
        <p>Chat langsung dengan penjual/pembeli via WhatsApp untuk sepakat harga dan metode serah terima.</p>
      </div>
      <div class="langkah-card ">
        <span class="tiket-no">NO. 04</span>
        <h4>Buku Berpindah Tangan</h4>
        <p>Ambil di titip kampus atau COD, lalu beri ulasan untuk bantu mahasiswa sesama prodi.</p>
      </div>
    </div>
  </div>
</section>

<!-- ══════════════════ TESTIMONI ══════════════════ -->
<section class="section perforated">
  <div class="container">
    <div class="section-head" data-anim="">
      <div><span class="eyebrow">Kata Mereka</span><h2>Cerita dari Sesama Mahasiswa</h2></div>
    </div>
    <div class="testi-grid" data-stagger="">
      <div class="testi-card ">
        <p class="quote">"Beli buku Keperawatan Medikal Bedah seharga sepertiga harga baru, kondisinya masih sangat layak dipakai dua semester."</p>
        <p class="who">Salsa W. — Ilmu Keperawatan</p>
      </div>
      <div class="testi-card ">
        <p class="quote">"Jual buku Algoritma semester lalu cuma butuh dua hari sampai ada yang ambil. Prosesnya gampang, tinggal chat via WA."</p>
        <p class="who">Dimas A. — Ilmu Komputer</p>
      </div>
      <div class="testi-card ">
        <p class="quote">"Filter per prodi bikin carinya gampang banget. Langsung ketemu buku Gizi Klinik yang lagi aku butuhin."</p>
        <p class="who">Nanda P. — Gizi</p>
      </div>
    </div>
  </div>
</section>

<!-- ══════════════════ CTA BANNER ══════════════════ -->
<section class="cta-banner cta-banner--img">
  <div class="container" data-anim="">
    <h2>Ada Buku Kuliah yang Sudah Tidak Terpakai?</h2>
    <p>Daripada menumpuk di kos, ubah jadi uang dan bantu mahasiswa Yatsi Madani lain dapat buku dengan harga lebih murah.</p>
    <a class="btn btn-primary" href="jual.php">Mulai Jual Buku</a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script>
function cariBuku() {
  const q = document.getElementById('inputCari').value.trim();
  if (q) window.location.href = 'katalog.php?q=' + encodeURIComponent(q);
  else   window.location.href = 'katalog.php';
}
</script>
