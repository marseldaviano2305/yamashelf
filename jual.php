<?php
$base_url    = '.';
$page_title  = 'Jual Buku';
$current_page = 'jual';
require __DIR__ . '/data/buku.php';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<style>
#stok::-webkit-outer-spin-button,
#stok::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
</style>

<section class="page-header page-header--img page-header--arsip">
  <div class="container">
    <span class="breadcrumb"><a href="index.php">Beranda</a> / Jual Buku</span>
    <h1>Jual Buku Kuliahmu</h1>
    <p>Isi detail buku dengan jujur dan jelas.</p>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:720px;">
    <div class="auth-card" style="margin:0;max-width:none;">
      <h2 style="text-align:left;">Detail Buku</h2>

      <div id="errorMsg" style="display:none;color:#C92A2A;font-size:.85rem;margin-bottom:12px;padding:10px 14px;border:1px solid #C92A2A;border-radius:6px;"></div>
      <div id="successMsg" style="display:none;color:#15315C;font-size:.85rem;margin-bottom:12px;padding:10px 14px;border:1px solid #15315C;border-radius:6px;"></div>

      <form id="formJual" onsubmit="handleJual(event)">
        <div class="field">
          <label>Judul Buku</label>
          <input type="text" id="judul" placeholder="Mis. Algoritma & Struktur Data" required>
        </div>
        <div class="field-row">
          <div class="field"><label>Penulis</label><input type="text" id="penulis" placeholder="Nama penulis" required></div>
          <div class="field"><label>Tahun Cetak</label><input type="number" id="tahun_cetak" placeholder="Mis. 2021" min="1990" max="2030" required></div>
        </div>
        <div class="field-row">
          <div class="field">
            <label>Kategori</label>
            <select id="kategori_id" required>
              <option value="">Pilih kategori</option>
              <?php
              $kat_stmt = $pdo->query('SELECT id, nama FROM kategori ORDER BY id');
              foreach ($kat_stmt->fetchAll() as $k):
              ?>
                <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Kondisi Buku</label>
            <select id="kondisi" required>
              <option value="">Pilih kondisi</option>
              <?php foreach ($daftar_kondisi as $key => $nama): ?>
                <option value="<?= $key ?>"><?= htmlspecialchars($nama) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="field-row">
          <div class="field"><label>Harga Jual (Rp)</label><input type="number" id="harga" placeholder="65000" min="1000" required></div>
          <div class="field"><label>Harga Beli Baru / Referensi (Rp)</label><input type="number" id="harga_asli" placeholder="145000"></div>
        </div>

        <div class="field">
          <label>Jumlah Stok</label>
          <div style="display:flex;align-items:center;gap:12px;margin-top:6px;">
            <button type="button" id="btnStokMinus"
              onclick="ubahStok(-1)"
              style="width:38px;height:38px;border:1.5px solid #D7DEE8;border-radius:6px;
                     background:#F3F6FB;font-size:1.2rem;cursor:pointer;
                     display:flex;align-items:center;justify-content:center;
                     transition:background .15s;">−</button>
            <input type="number" id="stok" value="1" min="1" max="99" readonly
              style="width:72px;text-align:center;border:1.5px solid #D7DEE8;
                     border-radius:6px;padding:8px;font-size:1rem;
                     font-family:'IBM Plex Mono',monospace;font-weight:600;
                     -moz-appearance:textfield;">
            <button type="button" id="btnStokPlus"
              onclick="ubahStok(1)"
              style="width:38px;height:38px;border:1.5px solid #D7DEE8;border-radius:6px;
                     background:#F3F6FB;font-size:1.2rem;cursor:pointer;
                     display:flex;align-items:center;justify-content:center;
                     transition:background .15s;">+</button>
          </div>
          <small style="color:#7C8696;display:block;margin-top:8px;">Jumlah eksemplar yang kamu jual.</small>
        </div>

        <div class="field">
          <label>Nomor Rak <span style="color:#7C8696;font-weight:400;">(opsional)</span></label>
          <input type="text" id="rak" placeholder="Mis. R2-A1" maxlength="20">
        </div>

        <div class="field">
          <label>Deskripsi Kondisi</label>
          <textarea id="deskripsi" rows="4" placeholder="Coretan, lipatan, kelengkapan halaman, dll." required></textarea>
        </div>
        <div class="field">
          <label>Foto Buku <span style="color:#7C8696;font-weight:400;">(maks. 4, JPG/PNG/WEBP, 2MB/foto)</span></label>
          <input type="file" id="fotoInput" accept="image/jpeg,image/png,image/webp" multiple>
          <small style="color:#7C8696;display:block;margin-top:6px;">Foto pertama jadi sampul utama.</small>
        </div>
        <button type="submit" id="btnJual" class="btn btn-primary btn-block">Unggah Buku</button>
      </form>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
  if (!sudahLogin()) {
    tampilkanToast('Kamu harus login untuk menjual buku.');
    setTimeout(() => window.location.href = 'login.php', 1200);
  }
});

function ubahStok(delta) {
  const inp = document.getElementById('stok');
  let v = (parseInt(inp.value) || 1) + delta;
  if (v < 1)  v = 1;
  if (v > 99) v = 99;
  inp.value = v;
}

async function handleJual(e) {
  e.preventDefault();
  if (!sudahLogin()) { window.location.href = 'login.php'; return; }

  const btn   = document.getElementById('btnJual');
  const errEl = document.getElementById('errorMsg');
  const sukEl = document.getElementById('successMsg');
  errEl.style.display = 'none';
  sukEl.style.display = 'none';
  btn.disabled = true;
  btn.textContent = 'Mengunggah...';

  const stokVal = parseInt(document.getElementById('stok').value) || 1;

  const payload = {
    judul       : document.getElementById('judul').value.trim(),
    penulis     : document.getElementById('penulis').value.trim(),
    tahun_cetak : document.getElementById('tahun_cetak').value,
    kategori_id : document.getElementById('kategori_id').value,
    kondisi     : document.getElementById('kondisi').value,
    harga       : document.getElementById('harga').value,
    harga_asli  : document.getElementById('harga_asli').value || null,
    deskripsi   : document.getElementById('deskripsi').value.trim(),
    rak         : document.getElementById('rak').value.trim() || null,
    stok        : stokVal,
  };

  try {
    const hasil = await apiFetch('api/buku.php', {
      method: 'POST',
      body: JSON.stringify(payload)
    });

    const bukuId = hasil.id;
    const files = document.getElementById('fotoInput').files;
    if (files.length > 0) {
      const form = new FormData();
      const maks = Math.min(files.length, 4);
      for (let i = 0; i < maks; i++) form.append('foto[]', files[i]);
      await fetch('api/foto.php?buku_id=' + bukuId, {
        method: 'POST',
        headers: { 'Authorization': 'Bearer ' + getToken() },
        body: form
      });
    }

    sukEl.textContent = 'Buku berhasil diunggah! Menunggu validasi admin sebelum tampil di katalog.';
    sukEl.style.display = 'block';
    setTimeout(() => window.location.href = 'index.php', 2200);

  } catch(err) {
    errEl.textContent = err.message;
    errEl.style.display = 'block';
    btn.disabled = false;
    btn.textContent = 'Unggah Buku';
  }
}
</script>
