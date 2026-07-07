<?php
$base_url    = '.';
$page_title  = 'Kontak';
$current_page = 'kontak';

$waktu_wib = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
$hari      = (int)$waktu_wib->format('N');   // 1 = Senin ... 7 = Minggu
$jam       = (int)$waktu_wib->format('H');
$sedang_online = ($hari >= 1 && $hari <= 5) && ($jam >= 9 && $jam < 17);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="page-header page-header--img page-header--gedung">
  <div class="container">
    <span class="breadcrumb" data-anim=""><a href="index.php">Beranda</a> / Kontak</span>
    <h1 data-anim="" data-delay="1">Ada yang Bisa Kami Bantu?</h1>
    <p data-anim="" data-delay="2">Mau tanya soal transaksi, kasih masukan buat platform ini, atau ada kendala waktu jual-beli buku? Tulis di bawah, atau langsung sapa kami lewat WhatsApp.</p>
  </div>
</section>

<section class="section">
  <div class="container kontak-layout">

    <div>
      <div class="kontak-info-card" data-anim="pb-slide-right" data-delay="1">
        <h5>Sekretariat</h5>
        <p style="margin:0;">Universitas Yatsi Madani<br>Tangerang, Banten</p>
      </div>
      <div class="kontak-info-card" data-anim="pb-slide-right" data-delay="2">
        <h5>Email</h5>
        <p style="margin:0;">yamashelf23@gmail.com</p>
      </div>
      <div class="kontak-info-card" data-anim="pb-slide-right" data-delay="3">
        <h5>Jam Layanan</h5>
        <p style="margin:0 0 8px;">Senin-Jumat, 09.00-17.00 WIB</p>
        <div class="status-dot-row">
          <span class="status-dot <?= $sedang_online ? 'online' : '' ?>"></span>
          <span class="status-text"><?= $sedang_online ? 'Sedang online, biasanya balas cepat' : 'Di luar jam layanan, balasan agak lebih lama' ?></span>
        </div>
      </div>
      <div class="kontak-info-card kontak-info-card--wa" data-anim="pb-slide-right" data-delay="4">
        <h5>Chat Langsung</h5>
        <p style="margin:0;">Butuh jawaban cepat? Sapa tim kami langsung lewat WhatsApp, tanpa perlu isi form.</p>
        <a class="btn btn-primary btn-sm" href="https://wa.me/6283891421139?text=Halo%20admin%20YamaShelf%2C%20saya%20mau%20bertanya" target="_blank" rel="noopener">
          Chat via WhatsApp
        </a>
      </div>
    </div>

    <div class="auth-card kontak-form-card" data-anim="pb-slide-left" style="margin:0;max-width:none;">
      <span class="form-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 4h16v16H4z" opacity="0"/><path d="M3 8l9 6 9-6"/><rect x="3" y="5" width="18" height="14" rx="1.5"/></svg>
      </span>
      <h2 style="text-align:left;">Kirim Pesan</h2>
      <p class="sub" style="text-align:left;">Ceritakan kendalamu, kami akan membalas melalui email yang kamu cantumkan.</p>
      <div id="kontakError" style="display:none;color:#C92A2A;font-size:.85rem;margin-bottom:12px;padding:10px 14px;border:1px solid #C92A2A;border-radius:6px;"></div>
      <div id="kontakSukses" style="display:none;color:#15315C;font-size:.85rem;margin-bottom:12px;padding:10px 14px;border:1px solid #15315C;border-radius:6px;"></div>
      <form class="js-kontak-form" id="formKontak" onsubmit="return handleKontak(event)">
        <div class="field"><label>Nama</label><input type="text" id="kontakNama" placeholder="Nama kamu" required></div>
        <div class="field"><label>Email</label><input type="email" id="kontakEmail" placeholder="nama@uym.ac.id" required></div>
        <div class="field">
          <label>Topik</label>
          <select id="kontakTopik" required>
            <option value="">Pilih topik</option>
            <option>Pertanyaan Umum</option>
            <option>Kendala Transaksi</option>
            <option>Laporan Penjual/Pembeli</option>
            <option>Saran Pengembangan</option>
          </select>
        </div>
        <div class="field"><label>Pesan</label><textarea id="kontakPesan" rows="4" placeholder="Tulis pesanmu di sini..." required></textarea></div>
        <button type="submit" id="btnKirimKontak" class="btn btn-primary btn-block btn-submit">Kirim Pesan</button>
      </form>
    </div>

  </div>
</section>

<!-- ══════════════════ FAQ ══════════════════ -->
<section class="section perforated">
  <div class="container">
    <div class="section-head" data-anim="" style="justify-content:center;text-align:center;">
      <div style="margin:0 auto;">
        <span class="eyebrow">Sebelum Bertanya</span>
        <h2>Pertanyaan yang Sering Muncul</h2>
      </div>
    </div>

    <div class="faq-list" data-stagger="">
      <div class="faq-item">
        <div class="faq-item__q"><span>Berapa lama biasanya dibalas?</span><span class="plus"></span></div>
        <div class="faq-item__a"><p>Selama jam layanan (Senin–Jumat, 09.00–17.00 WIB) pesan lewat form atau WhatsApp biasanya dibalas dalam hitungan jam. Di luar jam itu, balasan menyusul di hari kerja berikutnya.</p></div>
      </div>
      <div class="faq-item">
        <div class="faq-item__q"><span>Transaksi bermasalah, saya harus lapor ke mana?</span><span class="plus"></span></div>
        <div class="faq-item__a"><p>Pilih topik "Kendala Transaksi" atau "Laporan Penjual/Pembeli" di form ini, lalu sertakan judul buku dan nama akun yang terlibat supaya tim kami bisa menelusuri lebih cepat.</p></div>
      </div>
      <div class="faq-item">
        <div class="faq-item__q"><span>Boleh usul fitur baru untuk YamaShelf?</span><span class="plus"></span></div>
        <div class="faq-item__a"><p>Sangat boleh! Pilih topik "Saran Pengembangan". Platform ini dibangun oleh mahasiswa dan terus dikembangkan, jadi masukan dari sesama mahasiswa justru yang paling kami butuhkan.</p></div>
      </div>
      <div class="faq-item">
        <div class="faq-item__q"><span>Kontak ini juga untuk urusan akademik/skripsi?</span><span class="plus"></span></div>
        <div class="faq-item__a"><p>Bukan — halaman ini khusus untuk pertanyaan seputar penggunaan platform YamaShelf. Untuk urusan akademik silakan hubungi kanal resmi program studi masing-masing.</p></div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script>
async function handleKontak(e) {
  e.preventDefault();
  const btn     = document.getElementById('btnKirimKontak');
  const errEl   = document.getElementById('kontakError');
  const sukEl   = document.getElementById('kontakSukses');
  errEl.style.display = 'none';
  sukEl.style.display = 'none';

  const payload = {
    nama  : document.getElementById('kontakNama').value.trim(),
    email : document.getElementById('kontakEmail').value.trim(),
    topik : document.getElementById('kontakTopik').value,
    pesan : document.getElementById('kontakPesan').value.trim(),
  };

  btn.disabled = true;
  btn.textContent = 'Mengirim...';

  try {
    const res = await fetch('api/kontak.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Gagal mengirim pesan.');

    sukEl.textContent = data.message || 'Pesan berhasil dikirim. Terima kasih!';
    sukEl.style.display = 'block';
    document.getElementById('formKontak').reset();

  } catch (err) {
    errEl.textContent = err.message;
    errEl.style.display = 'block';
  } finally {
    btn.disabled = false;
    btn.textContent = 'Kirim Pesan';
  }
  return false;
}
</script>
