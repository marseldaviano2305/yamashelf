<?php
$base_url    = '.';
$page_title  = 'Keranjang';
$current_page = 'keranjang';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="page-header">
  <div class="container">
    <span class="breadcrumb"><a href="index.php">Beranda</a> / Keranjang</span>
    <h1>Keranjang Belanja</h1>
    <p>Tinjau buku yang akan kamu beli sebelum melanjutkan ke kesepakatan transaksi dengan penjual.</p>
  </div>
</section>

<section class="section">
  <div class="container cart-layout">

    <div id="daftarKeranjang">
      <p style="color:#7C8696;">Memuat keranjang...</p>
    </div>

    <aside class="ringkasan-box" data-anim="">
      <h4>Ringkasan Pesanan</h4>
      <div class="ringkasan-row"><span>Jumlah Buku</span><span id="ringkasJumlah">0</span></div>
      <div class="ringkasan-row"><span>Subtotal</span><span id="ringkasSubtotal">Rp0</span></div>
      <div class="ringkasan-row"><span>Biaya Serah Terima</span><span>Rp0 (COD)</span></div>
      <div class="ringkasan-total"><span>Total</span><span id="ringkasTotal">Rp0</span></div>
      <button id="btnCheckout" class="btn btn-primary btn-block" style="margin-top:18px;justify-content:center;" onclick="lanjutCheckout()">Lanjut ke Checkout</button>
      <a href="katalog.php" class="btn btn-block" style="margin-top:10px;justify-content:center;border-color:var(--paper-light);color:var(--paper-light);">Tambah Buku Lagi</a>
    </aside>

  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script>
let _keranjangData = [];

async function renderKeranjang() {
  const wrap     = document.getElementById('daftarKeranjang');
  const jumlahEl = document.getElementById('ringkasJumlah');
  const subEl    = document.getElementById('ringkasSubtotal');
  const totalEl  = document.getElementById('ringkasTotal');

  if (!sudahLogin()) {
    wrap.innerHTML = '<div class="empty-state"><div class="ico"><svg width=\"40\" height=\"40\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.4\" viewBox=\"0 0 24 24\"><rect x=\"3\" y=\"11\" width=\"18\" height=\"11\" rx=\"2\"/><path d=\"M7 11V7a5 5 0 0110 0v4\"/></svg></div>' +
      '<h3 style="font-family:var(--font-display);">Login untuk melihat keranjang</h3>' +
      '<p>Kamu perlu masuk terlebih dahulu.</p>' +
      '<a class="btn btn-dark" href="login.php" style="margin-top:14px;">Masuk Sekarang</a></div>';
    return;
  }

  try {
    const data = await apiFetch('api/keranjang.php');
    _keranjangData = data.items || [];

    if (_keranjangData.length === 0) {
      wrap.innerHTML = '<div class="empty-state"><div class="ico"><svg width=\"40\" height=\"40\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.4\" viewBox=\"0 0 24 24\"><path d=\"M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z\"/><line x1=\"3\" y1=\"6\" x2=\"21\" y2=\"6\"/><path d=\"M16 10a4 4 0 01-8 0\"/></svg></div>' +
        '<h3 style="font-family:var(--font-display);">Keranjangmu masih kosong</h3>' +
        '<p>Yuk jelajahi katalog dan temukan buku kuliah yang kamu butuhkan.</p>' +
        '<a class="btn btn-dark" href="katalog.php" style="margin-top:14px;">Jelajahi Katalog</a></div>';
      jumlahEl.textContent = '0';
      subEl.textContent    = 'Rp0';
      totalEl.textContent  = 'Rp0';
      return;
    }

    let html = '';
    _keranjangData.forEach(item => {
      const tersedia = item.status === 'tersedia' && item.stok > 0;
      const cover = item.foto_utama
        ? '<img src="uploads/buku/' + item.foto_utama + '" alt="' + item.judul + '" class="mini-cover" style="object-fit:cover;">'
        : '<div class="mini-cover" style="background:' + (item.warna_cover || '#15315C') + ';">' + item.judul + '</div>';
      html += '<div class="cart-item" style="' + (!tersedia ? 'opacity:.5;' : '') + '">' +
        cover +
        '<div>' +
          '<h4>' + item.judul + '</h4>' +
          '<span class="penulis-mini">' + item.penulis + ' — ' + item.penjual + '</span>' +
          (!tersedia ? '<span style="color:#C92A2A;font-size:.75rem;display:block;">Buku sudah tidak tersedia</span>' : '') +
        '</div>' +
        '<span class="harga-mini">' + formatRupiah(item.harga) + '</span>' +
        '<button class="hapus" onclick="hapusDariKeranjang(' + item.keranjang_id + ", '" + item.judul.replace(/'/g, "\\'") + "')" + '">Hapus</button>' +
      '</div>';
    });

    wrap.innerHTML = html;
    jumlahEl.textContent = data.jumlah;
    subEl.textContent    = formatRupiah(data.total);
    totalEl.textContent  = formatRupiah(data.total);

  } catch(e) {
    wrap.innerHTML = '<p style="color:#C92A2A;">Gagal memuat keranjang: ' + e.message + '</p>';
  }
}

function lanjutCheckout() {
  const aktif = _keranjangData.filter(i => i.status === 'tersedia' && i.stok > 0);
  if (aktif.length === 0) {
    tampilkanToast('Tidak ada buku yang tersedia di keranjangmu.');
    return;
  }
  window.location.href = 'checkout.php';
}

document.addEventListener('DOMContentLoaded', renderKeranjang);
</script>
