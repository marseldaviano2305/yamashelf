<?php
if (!isset($base_url)) { $base_url = '.'; }
?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <a class="brand" href="<?= $base_url ?>/index.php" style="color:#fff;">
          <img src="<?= $base_url ?>/assets/img/logo-uym.png" alt="Logo UYM" class="brand-logo-img">
          <span>YamaShelf</span>
        </a>
        <p>Media e-commerce mahasiswa untuk jual-beli buku bekas, dibangun oleh dan untuk komunitas Universitas Yatsi Madani.</p>
      </div>
      <div>
        <h5>Jelajah</h5>
        <ul>
          <li><a href="<?= $base_url ?>/katalog.php">Katalog Buku</a></li>
          <li><a href="<?= $base_url ?>/jual.php">Jual Buku</a></li>
          <li><a href="<?= $base_url ?>/keranjang.php">Keranjang</a></li>
        </ul>
      </div>
      <div>
        <h5>Tentang</h5>
        <ul>
          <li><a href="<?= $base_url ?>/tentang.php">Tentang Kami</a></li>
          <li><a href="<?= $base_url ?>/tentang.php#misi">Misi & Cerita</a></li>
          <li><a href="<?= $base_url ?>/kontak.php">Kontak</a></li>
        </ul>
      </div>
      <div>
        <h5>Kampus</h5>
        <ul>
          <li>Universitas Yatsi Madani</li>
          <li>Tangerang, Banten</li>
          <li>yamashelf23@gmail.com</li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> YamaShelf — Yatsi Madani Shelf</span>
      <span>Dibuat oleh mahasiswa dan untuk mahasiswa</span>
    </div>
  </div>
</footer>
<script src="<?= $base_url ?>/assets/js/main.js?v=5"></script>
<script src="<?= $base_url ?>/assets/js/animations.js?v=2"></script>
</body>
</html>
