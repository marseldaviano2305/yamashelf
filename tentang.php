<?php
$base_url    = '.';
$page_title  = 'Tentang Kami';
$current_page = 'tentang';

// Statistik live dari database — kalau koneksi gagal, jangan sampai
// seluruh halaman ikut down, cukup tampilkan angka fallback.
try {
    require __DIR__ . '/data/buku.php';
    $stats = $pdo->query('
        SELECT
          (SELECT COUNT(*) FROM buku)                              AS total_buku,
          (SELECT COUNT(*) FROM mahasiswa WHERE role="mahasiswa")  AS total_mahasiswa
    ')->fetch();
} catch (Throwable $e) {
    $stats = ['total_buku' => 0, 'total_mahasiswa' => 0];
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="page-header page-header--img page-header--gedung">
  <div class="container">
    <span class="breadcrumb" data-anim=""><a href="index.php">Beranda</a> / Tentang</span>
    <h1 data-anim="" data-delay="1">Buku yang Berpindah Tangan, Ilmu yang Terus Berjalan</h1>
    <p data-anim="" data-delay="2">YamaShelf lahir dari kegelisahan yang sama dirasakan hampir semua mahasiswa: kenapa buku kuliah yang cuma dipakai satu semester harus berakhir menumpuk di gudang? Ini cerita tentang bagaimana kami menjawabnya.</p>
  </div>
</section>

<!-- ══════════════════ STATS STRIP ══════════════════ -->
<section class="stats-strip">
  <div class="container stats-row">
    <div data-anim="" data-delay="1">
      <div class="num" data-target="<?= (int)$stats['total_buku'] ?>" data-suffix="+"><?= number_format((int)$stats['total_buku']) ?>+</div>
      <div class="label">Buku Terselamatkan</div>
    </div>
    <div data-anim="" data-delay="2">
      <div class="num" data-target="<?= (int)$stats['total_mahasiswa'] ?>" data-suffix=""><?= number_format((int)$stats['total_mahasiswa']) ?></div>
      <div class="label">Mahasiswa Tergabung</div>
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

<!-- ══════════════════ MISI ══════════════════ -->
<section class="section" id="misi">
  <div class="container">
    <div class="section-head" data-anim="">
      <div>
        <span class="eyebrow">Mengapa Kami Ada</span>
        <h2>Buku Kuliah Tidak Harus Jadi Beban</h2>
      </div>
      <p>Setiap semester, ratusan buku berhenti dipakai bukan karena tidak berguna, tapi karena pemiliknya sudah lulus mata kuliah. YamaShelf hadir supaya buku itu bisa terus berpindah tangan dan terus bermanfaat.</p>
    </div>

    <div class="misi-grid" data-stagger="">
      <div class="misi-card">
        <span class="ico"><svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5-10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></span>
        <h4>Dari Mahasiswa, untuk Mahasiswa</h4>
        <p>Setiap penjual dan pembeli di sini adalah bagian dari komunitas kampus yang sama — bukan toko buku anonim. Transaksi terasa lebih dekat, lebih jujur, dan lebih bisa dipercaya.</p>
      </div>
      <div class="misi-card">
        <span class="ico"><svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/></svg></span>
        <h4>Harga yang Bersahabat di Kantong</h4>
        <p>Rata-rata buku di sini terjual dengan potongan signifikan dari harga aslinya — cukup untuk meringankan sedikit beban biaya kuliah tiap semester.</p>
      </div>
      <div class="misi-card">
        <span class="ico"><svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10"/><polyline points="23 20 23 14 17 14"/><path d="M20.49 9A9 9 0 005.64 5.64L1 10M23 14l-4.64 4.36A9 9 0 013.51 15"/></svg></span>
        <h4>Buku yang Terus Berguna</h4>
        <p>Alih-alih tersimpan diam di gudang atau rak yang terlupakan, buku yang sudah tidak terpakai berpindah ke tangan mahasiswa lain yang justru sedang mencarinya.</p>
      </div>
    </div>
  </div>
</section>

<!-- ══════════════════ CERITA KAMI ══════════════════ -->
<section class="section perforated">
  <div class="container about-split">
    <div class="about-split__img" data-anim="pb-scale-in">
      <img src="assets/img/gedung-kampus.jpg" alt="Kampus Universitas Yatsi Madani" loading="lazy">
      <span class="about-split__tag">Kampus UYM</span>
    </div>
    <div class="about-split__text" data-anim="pb-slide-left" data-delay="1">
      <span class="eyebrow">Awal Mula</span>
      <h2 style="font-family:var(--font-display);font-size:1.7rem;margin:8px 0 16px;">Dimulai dari Rak Buku yang Terlupakan</h2>
      <p>Semuanya berawal dari hal sederhana: melihat buku-buku semester lalu teronggok di kosan, sementara di sisi lain ada adik tingkat yang justru kesulitan mencari edisi yang sama dengan harga yang wajar.</p>
      <p>Dari situ, kami — mahasiswa Universitas Yatsi Madani — membangun YamaShelf sebagai proyek nyata sekaligus jawaban atas masalah yang kami sendiri rasakan: pasar buku bekas antar mahasiswa yang mudah dipakai, jujur soal kondisi barang, dan tetap terasa seperti transaksi antar teman kampus.</p>
      <blockquote class="pull-quote">
        Kami tidak sedang membangun toko buku baru. Kami sedang membangun cara supaya buku yang sudah ada, sampai ke tangan yang tepat.
        <span>— Tim Pengembang YamaShelf</span>
      </blockquote>
    </div>
  </div>
</section>

<!-- ══════════════════ PERJALANAN ══════════════════ -->
<section class="section perforated">
  <div class="container" style="max-width:760px;">
    <div class="section-head" data-anim="">
      <div>
        <span class="eyebrow">Perjalanan Proyek</span>
        <h2>Sejarah Singkat</h2>
      </div>
    </div>
    <div class="timeline" data-stagger="pb-slide-right">
      <div class="timeline-item">
        <span class="thn">Tahap 1</span>
        <h4>Riset Kebutuhan Mahasiswa</h4>
        <p>Mengumpulkan masukan langsung dari mahasiswa lintas program studi mengenai kesulitan mencari buku kuliah dengan harga wajar dan kondisi yang bisa dipercaya.</p>
      </div>
      <div class="timeline-item">
        <span class="thn">Tahap 2</span>
        <h4>Perancangan Tampilan</h4>
        <p>Menyusun konsep antarmuka bergaya katalog perpustakaan — hangat, akrab, dan personal — supaya menjelajah buku terasa seperti membuka rak sungguhan, bukan sekadar daftar belanja.</p>
      </div>
      <div class="timeline-item">
        <span class="thn">Tahap 3</span>
        <h4>Pengembangan Front-End</h4>
        <p>Membangun halaman beranda, katalog, detail buku, keranjang, hingga form akun menggunakan PHP sebagai dasar templating dan struktur halaman.</p>
      </div>
      <div class="timeline-item">
        <span class="thn">Tahap 4 <span class="thn-badge">Selesai</span></span>
        <h4>Integrasi Back-End & Basis Data</h4>
        <p>Menghubungkan seluruh alur — katalog, keranjang, transaksi, notifikasi, hingga akun mahasiswa — ke basis data MySQL sungguhan, lengkap dengan sistem login dan pengelolaan stok.</p>
      </div>
      <div class="timeline-item is-progres">
        <span class="thn">Tahap 5 <span class="thn-badge">Berlangsung</span></span>
        <h4>Polesan Akhir & Animasi</h4>
        <p>Menghaluskan pengalaman pengguna lewat micro-interaction, animasi saat scroll, dan detail visual kecil — supaya setiap halaman terasa hidup, bukan sekadar formulir digital.</p>
      </div>
    </div>
  </div>
</section>

<!-- ══════════════════ TESTIMONI ══════════════════ -->
<section class="section">
  <div class="container">
    <div class="section-head" data-anim="">
      <div><span class="eyebrow">Kata Mereka</span><h2>Kenapa Mereka Percaya YamaShelf</h2></div>
    </div>
    <div class="testi-grid" data-stagger="">
      <div class="testi-card">
        <p class="quote">"Awalnya cuma iseng jual buku semester lalu, eh ternyata banyak juga yang butuh. Rasanya senang buku yang tadinya nganggur jadi berguna lagi buat orang lain."</p>
        <p class="who">Rafi H. — Bisnis Digital</p>
      </div>
      <div class="testi-card">
        <p class="quote">"Yang paling kerasa itu rasa percayanya — sama-sama mahasiswa UYM, jadi lebih tenang pas transaksi ketimbang beli dari orang yang gak dikenal sama sekali."</p>
        <p class="who">Salsa W. — Ilmu Keperawatan</p>
      </div>
      <div class="testi-card">
        <p class="quote">"Suka sama idenya karena kerasa dibangun buat kebutuhan kita sendiri, bukan sekadar marketplace umum yang ditempel-tempelin buat mahasiswa."</p>
        <p class="who">Dimas A. — Ilmu Komputer</p>
      </div>
    </div>
  </div>
</section>

<!-- ══════════════════ CTA BANNER ══════════════════ -->
<section class="cta-banner cta-banner--img">
  <div class="container" data-anim="">
    <h2>Rak Bukumu Ada yang Menunggu</h2>
    <p>Satu buku yang kamu lepas hari ini, bisa jadi penyelamat nilai UAS mahasiswa lain semester depan. Yuk jadi bagian dari komunitas yang menjaga buku tetap bermanfaat lebih lama.</p>
    <div style="display:flex;gap:12px;flex-wrap:wrap;justify-content:center;margin-top:8px;">
      <a class="btn btn-primary" href="register.php">Daftar Sekarang</a>
      <a class="btn btn-dark" href="katalog.php">Jelajahi Katalog</a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
