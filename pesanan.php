<?php
$base_url     = '.';
$page_title   = 'Pesanan Saya';
$current_page = 'pesanan';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="page-header">
  <div class="container">
    <span class="breadcrumb"><a href="index.php">Beranda</a> / Pesanan Saya</span>
    <h1>Pesanan Saya</h1>
    <p>Riwayat semua buku yang pernah kamu pesan, lengkap dengan status dan akses chat ke penjual.</p>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:760px;">
    <div id="daftarPesanan">
      <p style="color:#7C8696;">Memuat riwayat pesanan...</p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
<style>
.pesanan-card{display:flex;gap:14px;align-items:center;padding:16px;border:1.5px solid #D7DEE8;border-radius:12px;background:#fff;margin-bottom:14px;flex-wrap:wrap;}
.pesanan-card .mini-cover{width:52px;height:70px;object-fit:cover;border-radius:6px;flex-shrink:0;display:flex;align-items:center;justify-content:center;color:#fff;font-size:.55rem;text-align:center;padding:4px;}
.pesanan-badge{font-family:'IBM Plex Mono',monospace;font-size:.7rem;padding:4px 10px;border-radius:4px;white-space:nowrap;}
</style>
<script>
const statusStylePesanan = {
  menunggu   : { bg:'#F2A93B22', color:'#F2A93B', label:'Menunggu' },
  selesai    : { bg:'#15315C22', color:'#15315C', label:'Selesai' },
  dibatalkan : { bg:'#C92A2A22', color:'#C92A2A', label:'Dibatalkan' },
};

async function renderPesananSaya() {
  const wrap = document.getElementById('daftarPesanan');

  if (!sudahLogin()) {
    wrap.innerHTML = '<div class="empty-state"><h3 style="font-family:var(--font-display);">Login untuk melihat pesananmu</h3>' +
      '<p>Kamu perlu masuk terlebih dahulu.</p>' +
      '<a class="btn btn-dark" href="login.php" style="margin-top:14px;">Masuk Sekarang</a></div>';
    return;
  }

  try {
    const list = await apiFetch('api/pesanan.php');

    if (!list.length) {
      wrap.innerHTML = '<div class="empty-state"><h3 style="font-family:var(--font-display);">Belum ada pesanan</h3>' +
        '<p>Yuk jelajahi katalog dan pesan buku kuliah yang kamu butuhkan.</p>' +
        '<a class="btn btn-dark" href="katalog.php" style="margin-top:14px;">Jelajahi Katalog</a></div>';
      return;
    }

    wrap.innerHTML = list.map(p => {
      const st = statusStylePesanan[p.status] || statusStylePesanan['menunggu'];
      const cover = p.foto_utama
        ? '<img src="uploads/buku/' + p.foto_utama + '" alt="' + p.judul + '" class="mini-cover">'
        : '<div class="mini-cover" style="background:#15315C;">' + p.judul + '</div>';

      return '<div class="pesanan-card">' +
        cover +
        '<div style="flex:1;min-width:180px;">' +
          '<p style="margin:0;font-family:\'IBM Plex Mono\',monospace;font-size:.7rem;color:#7C8696;">' + (p.kode_pesanan || '-') + '</p>' +
          '<h4 style="margin:2px 0;">' + p.judul + '</h4>' +
          '<p style="margin:0;font-size:.82rem;color:#515A6B;">Penjual: ' + p.nama_penjual + '</p>' +
        '</div>' +
        '<div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px;">' +
          '<span class="pesanan-badge" style="background:' + st.bg + ';color:' + st.color + ';">' + st.label + '</span>' +
          '<a href="chat.php?id=' + p.id + '" class="btn btn-dark btn-sm">Buka Chat</a>' +
        '</div>' +
      '</div>';
    }).join('');

  } catch(e) {
    wrap.innerHTML = '<p style="color:#C92A2A;">Gagal memuat pesanan: ' + e.message + '</p>';
  }
}

document.addEventListener('DOMContentLoaded', renderPesananSaya);
</script>
