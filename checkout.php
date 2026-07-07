<?php
$base_url    = '.';
$page_title  = 'Checkout';
$current_page = 'keranjang';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="page-header">
  <div class="container">
    <span class="breadcrumb"><a href="index.php">Beranda</a> / <a href="keranjang.php">Keranjang</a> / Checkout</span>
    <h1>Konfirmasi Pesanan</h1>
    <p>Lengkapi data serah terima. Penjual akan menghubungimu via WhatsApp untuk menjadwalkan pertemuan.</p>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:640px;">
    <div class="auth-card" style="margin:0;">

      <!-- Ringkasan buku yang akan dibeli -->
      <h2 style="text-align:left;">Buku yang Dibeli</h2>
      <div id="ringkasanBuku" style="margin-bottom:24px;">
        <p style="color:#7C8696;">Memuat...</p>
      </div>

      <h2 style="text-align:left;margin-top:8px;">Detail Serah Terima</h2>

      <div id="errorMsg" style="display:none;color:#C92A2A;font-size:.85rem;margin-bottom:12px;padding:10px 14px;border:1px solid #C92A2A;border-radius:6px;"></div>

      <form id="formCheckout" onsubmit="handleCheckout(event)">
        <div class="field">
          <label>Metode Serah Terima</label>
          <select id="metode" required>
            <option value="">Pilih metode</option>
            <option value="cod_kampus">COD di Area Kampus</option>
            <option value="antar_jemput_kos">Antar Jemput Sekitar Kos</option>
            <option value="titik_kumpul_fakultas">Diambil di Titik Kumpul Fakultas</option>
          </select>
        </div>
        <div class="field">
          <label>Catatan untuk Penjual (opsional)</label>
          <textarea id="catatan" rows="3" placeholder="Mis. waktu yang disukai untuk bertemu, lokasi kos, dll."></textarea>
        </div>
        <button type="submit" id="btnPesan" class="btn btn-primary btn-block">Kirim Pesanan</button>
      </form>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script>
let _bukuIds = [];

// Ambil keranjang, tampilkan ringkasan
async function muatRingkasan() {
  if (!sudahLogin()) {
    window.location.href = 'login.php';
    return;
  }
  try {
    const data = await apiFetch('api/keranjang.php');
    const items = (data.items || []).filter(i => i.status === 'tersedia' && i.stok > 0);

    if (items.length === 0) {
      window.location.href = 'keranjang.php';
      return;
    }

    _bukuIds = items.map(i => i.buku_id);

    let html = '';
    items.forEach(item => {
      const cover = item.foto_utama
        ? '<img src="uploads/buku/' + item.foto_utama + '" alt="' + item.judul + '" class="mini-cover" style="flex-shrink:0;width:48px;height:64px;object-fit:cover;">'
        : '<div class="mini-cover" style="background:' + (item.warna_cover || '#15315C') + ';flex-shrink:0;width:48px;height:64px;font-size:.6rem;">' + item.judul + '</div>';
      html += '<div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid rgba(0,0,0,.08);">' +
        cover +
        '<div style="flex:1;">' +
          '<strong>' + item.judul + '</strong><br>' +
          '<span style="font-size:.8rem;color:#7C8696;">' + item.penulis + ' — Dijual oleh ' + item.penjual + '</span>' +
        '</div>' +
        '<span style="font-weight:600;">' + formatRupiah(item.harga) + '</span>' +
      '</div>';
    });
    html += '<div style="display:flex;justify-content:space-between;padding:12px 0;font-weight:600;">' +
      '<span>Total (' + items.length + ' buku)</span>' +
      '<span>' + formatRupiah(data.total) + '</span>' +
    '</div>';

    document.getElementById('ringkasanBuku').innerHTML = html;

  } catch(e) {
    document.getElementById('ringkasanBuku').innerHTML = '<p style="color:#C92A2A;">' + e.message + '</p>';
  }
}

async function handleCheckout(e) {
  e.preventDefault();
  const btn    = document.getElementById('btnPesan');
  const errEl  = document.getElementById('errorMsg');
  errEl.style.display = 'none';
  btn.disabled = true;
  btn.textContent = 'Mengirim Pesanan...';

  const metode  = document.getElementById('metode').value;
  const catatan = document.getElementById('catatan').value.trim();

  try {
    const hasil = await apiFetch('api/pesanan.php', {
      method: 'POST',
      body: JSON.stringify({
        buku_ids            : _bukuIds,
        metode_serah_terima : metode,
        catatan             : catatan || null,
      })
    });

    tampilkanToast('Pesanan berhasil dibuat! Kode: ' + (hasil.kode_pesanan || ''));
    if (hasil.pesanan_ids && hasil.pesanan_ids.length === 1) {
      setTimeout(() => window.location.href = 'chat.php?id=' + hasil.pesanan_ids[0], 1800);
    } else {
      setTimeout(() => window.location.href = 'index.php', 1800);
    }

  } catch(err) {
    errEl.textContent = err.message;
    errEl.style.display = 'block';
    btn.disabled = false;
    btn.textContent = 'Kirim Pesanan';
  }
}

document.addEventListener('DOMContentLoaded', muatRingkasan);
</script>
