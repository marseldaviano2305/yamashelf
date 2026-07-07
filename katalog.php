<?php
$base_url    = '.';
$page_title  = 'Katalog Buku';
$current_page = 'katalog';
require __DIR__ . '/data/buku.php';

// ── Parameter filter ────────────────────────────────────────
$filter_kategori = $_GET['kategori'] ?? '';
$filter_kondisi  = $_GET['kondisi']  ?? '';
$filter_prodi    = $_GET['prodi']    ?? '';
$filter_stok     = $_GET['stok']     ?? 'tersedia';
$keyword         = trim($_GET['q']   ?? '');
$sort            = $_GET['sort']     ?? 'terbaru';

// ── Bangun query ─────────────────────────────────────────────
$where  = [];
$params = [];

if ($filter_stok === 'habis') {
    $where[] = '(b.status = "terjual" OR b.stok = 0)';
} elseif ($filter_stok === 'semua') {
    $where[] = 'b.status IN ("tersedia","terjual")';
} else {
    $where[] = 'b.status = "tersedia" AND b.stok > 0';
}

if ($filter_kategori !== '') { $where[] = 'k.slug = ?';    $params[] = $filter_kategori; }
if ($filter_kondisi  !== '') { $where[] = 'b.kondisi = ?'; $params[] = $filter_kondisi; }
if ($filter_prodi    !== '') { $where[] = 'm.prodi = ?';   $params[] = $filter_prodi; }
if ($keyword !== '') {
    $where[]  = '(b.judul LIKE ? OR b.penulis LIKE ?)';
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

$order = match($sort) {
    'termurah'  => 'b.harga ASC',
    'termahal'  => 'b.harga DESC',
    'stok_asc'  => 'b.stok ASC',
    'stok_desc' => 'b.stok DESC',
    default     => 'b.dibuat_pada DESC',
};

$sql = "
    SELECT b.id, b.judul, b.penulis, b.kondisi, b.tahun_cetak AS tahun,
           b.harga, b.harga_asli, b.rak, b.warna_cover AS warna, b.stok, b.status,
           k.slug AS kategori, k.nama AS kategori_nama,
           m.nama_lengkap AS penjual, m.prodi AS prodi_penjual,
           (SELECT nama_file FROM foto_buku WHERE buku_id = b.id ORDER BY urutan LIMIT 1) AS foto_utama
    FROM buku b
    JOIN kategori k  ON b.kategori_id = k.id
    JOIN mahasiswa m ON b.penjual_id  = m.id
    WHERE " . (!empty($where) ? implode(' AND ', $where) : '1=1') . "
    ORDER BY $order
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$hasil = $stmt->fetchAll();

// ── Ringkasan stok global ────────────────────────────────────
$base_where  = [];
$base_params = [];
if ($filter_kategori !== '') { $base_where[] = 'k.slug = ?';    $base_params[] = $filter_kategori; }
if ($filter_kondisi  !== '') { $base_where[] = 'b.kondisi = ?'; $base_params[] = $filter_kondisi; }
if ($filter_prodi    !== '') { $base_where[] = 'm.prodi = ?';   $base_params[] = $filter_prodi; }
if ($keyword !== '') {
    $base_where[] = '(b.judul LIKE ? OR b.penulis LIKE ?)';
    $base_params[] = "%$keyword%";
    $base_params[] = "%$keyword%";
}
$bw = !empty($base_where) ? 'AND ' . implode(' AND ', $base_where) : '';

$ringkasan = $pdo->prepare("
    SELECT
        SUM(CASE WHEN b.status = 'tersedia' AND b.stok > 0 THEN 1 ELSE 0 END) AS tersedia,
        SUM(CASE WHEN b.status = 'terjual'  OR  b.stok = 0 THEN 1 ELSE 0 END) AS habis,
        SUM(b.stok) AS total_eksemplar
    FROM buku b
    JOIN kategori k  ON b.kategori_id = k.id
    JOIN mahasiswa m ON b.penjual_id  = m.id
    WHERE b.status IN ('tersedia','terjual') $bw
");
$ringkasan->execute($base_params);
$stok_stat = $ringkasan->fetch();

// ── Precompute nilai untuk menghindari PHP di dalam atribut CSS ──
$jml_tersedia    = (int)($stok_stat['tersedia']      ?? 0);
$jml_habis       = (int)($stok_stat['habis']         ?? 0);
$jml_semua       = $jml_tersedia + $jml_habis;
$jml_total_eks   = (int)($stok_stat['total_eksemplar'] ?? 0);

$tab_tersedia_aktif = $filter_stok === 'tersedia';
$tab_habis_aktif    = $filter_stok === 'habis';
$tab_semua_aktif    = $filter_stok === 'semua';

$url_tersedia = '?' . http_build_query(array_merge($_GET, ['stok' => 'tersedia']));
$url_habis    = '?' . http_build_query(array_merge($_GET, ['stok' => 'habis']));
$url_semua    = '?' . http_build_query(array_merge($_GET, ['stok' => 'semua']));

$qs = [
    'prodi'    => $filter_prodi,
    'kategori' => $filter_kategori,
    'kondisi'  => $filter_kondisi,
    'q'        => $keyword,
    'stok'     => $filter_stok,
];
$url_sort_terbaru   = '?' . http_build_query(array_merge($qs, ['sort' => 'terbaru']));
$url_sort_termurah  = '?' . http_build_query(array_merge($qs, ['sort' => 'termurah']));
$url_sort_termahal  = '?' . http_build_query(array_merge($qs, ['sort' => 'termahal']));
$url_sort_stok_desc = '?' . http_build_query(array_merge($qs, ['sort' => 'stok_desc']));
$url_sort_stok_asc  = '?' . http_build_query(array_merge($qs, ['sort' => 'stok_asc']));

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="page-header page-header--katalog page-header--img page-header--perpus">
  <div class="container">
    <span class="breadcrumb"><a href="index.php">Beranda</a> / <span>Katalog</span></span>
    <div class="page-header__inner">
      <div class="page-header__text">
        <h1>Katalog Buku Bekas</h1>
        <p>Semua buku berasal dari mahasiswa Universitas Yatsi Madani. Gunakan filter untuk mempersempit pencarian.</p>
      </div>
      <!-- ── Stat Cards Ringkasan Stok ── -->
      <div class="stok-stats">
        <a href="<?= $url_tersedia ?>" class="stok-stat-card stok-stat-card--tersedia <?= $tab_tersedia_aktif ? 'stok-stat-card--aktif' : '' ?>">
          <span class="stok-stat-card__dot stok-stat-card__dot--hijau"></span>
          <div>
            <span class="stok-stat-card__angka"><?= $jml_tersedia ?></span>
            <span class="stok-stat-card__label">Tersedia</span>
          </div>
        </a>

        <a href="<?= $url_habis ?>" class="stok-stat-card stok-stat-card--habis <?= $tab_habis_aktif ? 'stok-stat-card--aktif' : '' ?>">
          <span class="stok-stat-card__dot stok-stat-card__dot--merah"></span>
          <div>
            <span class="stok-stat-card__angka"><?= $jml_habis ?></span>
            <span class="stok-stat-card__label">Stok Habis</span>
          </div>
        </a>

        <a href="<?= $url_semua ?>" class="stok-stat-card stok-stat-card--semua <?= $tab_semua_aktif ? 'stok-stat-card--aktif' : '' ?>">
          <span class="stok-stat-card__dot stok-stat-card__dot--abu"></span>
          <div>
            <span class="stok-stat-card__angka"><?= $jml_semua ?></span>
            <span class="stok-stat-card__label">Semua Buku</span>
          </div>
        </a>

        <div class="stok-stat-card stok-stat-card--eksemplar">
          <span class="stok-stat-card__dot stok-stat-card__dot--gold"></span>
          <div>
            <span class="stok-stat-card__angka stok-stat-card__angka--gold"><?= $jml_total_eks ?></span>
            <span class="stok-stat-card__label">Total Eks.</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="katalog-layout">

      <!-- ── Sidebar Filter ──────────────────────────────── -->
      <aside class="filter-box">
        <div class="filter-box__header">
          <h4>Filter Pencarian</h4>
          <?php if ($filter_kategori || $filter_kondisi || $filter_prodi || $keyword || $filter_stok !== 'tersedia'): ?>
            <a href="katalog.php" class="filter-box__reset">Reset</a>
          <?php endif; ?>
        </div>

        <form method="get" action="katalog.php">

          <div class="filter-search-field">
            <input type="text" id="q" name="q"
                   placeholder="Cari judul atau penulis..."
                   value="<?= htmlspecialchars($keyword) ?>">
          </div>

          <div class="filter-group">
            <h5>Status Stok</h5>
            <?php
            $stok_opts = [
                'tersedia' => ['label' => 'Tersedia',   'cls' => 'dot--hijau'],
                'habis'    => ['label' => 'Stok Habis', 'cls' => 'dot--merah'],
                'semua'    => ['label' => 'Semua',      'cls' => 'dot--abu'],
            ];
            foreach ($stok_opts as $val => $opt):
            ?>
              <label class="filter-label-dot">
                <input type="radio" name="stok" value="<?= $val ?>"
                       <?= $filter_stok === $val ? 'checked' : '' ?>
                       onchange="this.form.submit()">
                <span class="dot <?= $opt['cls'] ?>"></span>
                <?= $opt['label'] ?>
              </label>
            <?php endforeach; ?>
          </div>

          <div class="filter-group">
            <h5>Program Studi Penjual</h5>
            <label>
              <input type="radio" name="prodi" value=""
                     <?= $filter_prodi === '' ? 'checked' : '' ?>
                     onchange="this.form.submit()"> Semua Prodi
            </label>
            <?php foreach ($daftar_prodi as $prodi): ?>
              <label>
                <input type="radio" name="prodi"
                       value="<?= htmlspecialchars($prodi) ?>"
                       <?= $filter_prodi === $prodi ? 'checked' : '' ?>
                       onchange="this.form.submit()">
                <?= htmlspecialchars($prodi) ?>
              </label>
            <?php endforeach; ?>
          </div>

          <div class="filter-group">
            <h5>Kategori Buku</h5>
            <label>
              <input type="radio" name="kategori" value=""
                     <?= $filter_kategori === '' ? 'checked' : '' ?>
                     onchange="this.form.submit()"> Semua Kategori
            </label>
            <?php foreach ($daftar_kategori as $key => $nama): ?>
              <label>
                <input type="radio" name="kategori" value="<?= $key ?>"
                       <?= $filter_kategori === $key ? 'checked' : '' ?>
                       onchange="this.form.submit()">
                <?= htmlspecialchars($nama) ?>
              </label>
            <?php endforeach; ?>
          </div>

          <div class="filter-group">
            <h5>Kondisi</h5>
            <?php foreach ($daftar_kondisi as $key => $nama): ?>
              <label>
                <input type="radio" name="kondisi" value="<?= $key ?>"
                       <?= $filter_kondisi === $key ? 'checked' : '' ?>
                       onchange="this.form.submit()">
                <?= htmlspecialchars($nama) ?>
              </label>
            <?php endforeach; ?>
            <label>
              <input type="radio" name="kondisi" value=""
                     <?= $filter_kondisi === '' ? 'checked' : '' ?>
                     onchange="this.form.submit()"> Semua Kondisi
            </label>
          </div>

          <div class="filter-actions">
            <button type="submit" class="btn btn-dark btn-block">Terapkan Filter</button>
            <?php if ($filter_kategori || $filter_kondisi || $filter_prodi || $keyword || $filter_stok !== 'tersedia'): ?>
              <a href="katalog.php" class="btn btn-block" style="margin-top:8px;text-align:center;">
                ✕ Reset Semua Filter
              </a>
            <?php endif; ?>
          </div>

        </form>
      </aside>

      <!-- ── Grid Buku ───────────────────────────────────── -->
      <div class="katalog-main">
        <div class="toolbar" data-anim="">
          <div class="toolbar__info">
            <span class="toolbar__count">
              <strong><?= count($hasil) ?></strong> buku ditemukan
            </span>
            <?php if ($filter_prodi || $filter_kategori || $filter_kondisi || $keyword): ?>
              <div class="toolbar__tags">
                <?php if ($keyword): ?>
                  <span class="toolbar__tag">"<?= htmlspecialchars($keyword) ?>"</span>
                <?php endif; ?>
                <?php if ($filter_prodi): ?>
                  <span class="toolbar__tag"><?= htmlspecialchars($filter_prodi) ?></span>
                <?php endif; ?>
                <?php if ($filter_kategori): ?>
                  <span class="toolbar__tag"><?= htmlspecialchars($daftar_kategori[$filter_kategori] ?? $filter_kategori) ?></span>
                <?php endif; ?>
                <?php if ($filter_kondisi): ?>
                  <span class="toolbar__tag"><?= htmlspecialchars($daftar_kondisi[$filter_kondisi] ?? $filter_kondisi) ?></span>
                <?php endif; ?>
              </div>
            <?php endif; ?>
            <?php if ($filter_stok === 'habis'): ?>
              <span class="toolbar__badge-habis">⚠ Menampilkan stok habis</span>
            <?php endif; ?>
          </div>
          <div class="toolbar__sort">
            <label for="sort-select" class="toolbar__sort-label">Urutkan:</label>
            <select id="sort-select" onchange="window.location.href=this.value">
              <option value="<?= $url_sort_terbaru   ?>" <?= $sort === 'terbaru'   ? 'selected' : '' ?>>Terbaru</option>
              <option value="<?= $url_sort_termurah  ?>" <?= $sort === 'termurah'  ? 'selected' : '' ?>>Harga Termurah</option>
              <option value="<?= $url_sort_termahal  ?>" <?= $sort === 'termahal'  ? 'selected' : '' ?>>Harga Termahal</option>
              <option value="<?= $url_sort_stok_desc ?>" <?= $sort === 'stok_desc' ? 'selected' : '' ?>>Stok Terbanyak</option>
              <option value="<?= $url_sort_stok_asc  ?>" <?= $sort === 'stok_asc'  ? 'selected' : '' ?>>Stok Tersedikit</option>
            </select>
          </div>
        </div>

        <?php if (empty($hasil)): ?>
          <div class="empty-state">
            <div class="ico">
              <?php if ($filter_stok === 'habis'): ?>
                <svg width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24">
                  <circle cx="12" cy="12" r="10"/>
                  <line x1="8" y1="12" x2="16" y2="12"/>
                </svg>
              <?php else: ?>
                <svg width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24">
                  <circle cx="11" cy="11" r="8"/>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
              <?php endif; ?>
            </div>
            <h3 style="font-family:var(--font-display);">
              <?= $filter_stok === 'habis' ? 'Tidak ada buku yang stoknya habis' : 'Belum ada buku yang cocok' ?>
            </h3>
            <p>
              <?= $filter_stok === 'habis' ? 'Semua buku masih tersedia.' : 'Coba ubah kata kunci, prodi, atau kategori pencarianmu.' ?>
            </p>
          </div>

        <?php else: ?>
          <div class="buku-grid">
            <?php foreach ($hasil as $b):
              $stok_val    = (int)$b['stok'];
              $stok_habis  = ($b['status'] === 'terjual' || $stok_val === 0);
              $stok_rendah = (!$stok_habis && $stok_val <= 2);
              // Bar referensi 20 eks agar lebih informatif untuk stok besar
              $pct_bar     = min(100, round(($stok_val / 20) * 100));

              // Semua class/kondisi dihitung di PHP — tidak ada PHP di dalam value CSS
              $card_class  = 'buku-card' . ($stok_habis ? ' buku-card--habis' : '');
              $stamp_class = 'stamp' . ($stok_habis ? ' stamp--habis' : ($stok_rendah ? ' stamp--rendah' : ''));
              $stok_label  = $stok_habis ? 'STOK HABIS' : 'STOK ' . $stok_val;
              $bar_class   = 'stok-bar-fill' . ($stok_rendah ? ' stok-bar-fill--rendah' : '');
            ?>
              <div class="<?= $card_class ?>">

                <span class="<?= $stamp_class ?>">
                  <?= htmlspecialchars($daftar_kondisi[$b['kondisi']]) ?><br>
                  <?= $stok_label ?>
                </span>

                <div class="buku-cover <?= $stok_habis ? 'buku-cover--habis' : '' ?>"
                     style="background:<?= htmlspecialchars($b['warna']) ?>;">
                  <?php if (!empty($b['foto_utama'])): ?>
                    <img src="uploads/buku/<?= htmlspecialchars($b['foto_utama']) ?>"
                         alt="<?= htmlspecialchars($b['judul']) ?>"
                         style="width:100%;height:100%;object-fit:cover;display:block;">
                  <?php else: ?>
                    <span style="padding:8px;text-align:center;"><?= htmlspecialchars($b['judul']) ?></span>
                  <?php endif; ?>

                  <?php if ($stok_habis): ?>
                    <div class="cover-overlay cover-overlay--habis">
                      <span class="cover-badge cover-badge--habis">STOK HABIS</span>
                    </div>
                  <?php elseif ($stok_rendah): ?>
                    <div class="cover-overlay cover-overlay--rendah">
                      <span class="cover-badge cover-badge--rendah">SISA <?= $stok_val ?></span>
                    </div>
                  <?php endif; ?>
                </div>

                <div class="buku-body">
                  <span class="rak">
                    RAK <?= htmlspecialchars($b['rak'] ?? '-') ?> &middot; <?= htmlspecialchars($b['kategori_nama']) ?>
                  </span>
                  <h3><?= htmlspecialchars($b['judul']) ?></h3>
                  <span class="penulis">oleh <?= htmlspecialchars($b['penulis']) ?></span>
                  <span class="prodi-penjual">Penjual: <?= htmlspecialchars($b['prodi_penjual']) ?></span>

                  <?php if (!$stok_habis): ?>
                    <div class="stok-bar-wrap">
                      <div class="stok-bar-header">
                        <span class="stok-bar-label">STOK</span>
                        <span class="stok-bar-value <?= $stok_rendah ? 'stok-bar-value--rendah' : 'stok-bar-value--normal' ?>">
                          <?= $stok_val ?> eks
                        </span>
                      </div>
                      <div class="stok-bar-track">
                        <div class="<?= $bar_class ?>" style="width:<?= $pct_bar ?>%;"></div>
                      </div>
                    </div>
                  <?php endif; ?>

                  <div class="harga-row">
                    <span class="harga <?= $stok_habis ? 'harga--habis' : '' ?>"><?= format_rupiah($b['harga']) ?></span>
                    <?php if ($b['harga_asli']): ?>
                      <span class="harga-asli"><?= format_rupiah($b['harga_asli']) ?></span>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="buku-footer">
                  <a class="lihat" href="detail-buku.php?id=<?= $b['id'] ?>">Lihat</a>
                  <?php if ($stok_habis): ?>
                    <button type="button" class="tambah tambah--habis" disabled>Habis</button>
                  <?php else: ?>
                    <button type="button" class="tambah"
                      onclick="tambahKeranjang(<?= $b['id'] ?>, '<?= htmlspecialchars($b['judul'], ENT_QUOTES) ?>', <?= $b['harga'] ?>, '<?= htmlspecialchars($b['warna'], ENT_QUOTES) ?>')">
                      + Keranjang
                    </button>
                  <?php endif; ?>
                </div>

              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div><!-- /.katalog-main -->

    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
