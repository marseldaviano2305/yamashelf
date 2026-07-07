<?php
$base_url     = '.';
$page_title   = 'Panel Admin';
$current_page = 'admin';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<section class="page-header">
  <div class="container">
    <span class="breadcrumb"><a href="index.php">Beranda</a> / Panel Admin</span>
    <h1>Panel Admin</h1>
    <p>Kelola pengguna, validasi &amp; edit buku, dan atur status transaksi.</p>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:960px;">

    <div id="adminCekAkses" style="text-align:center;padding:40px 0;color:#7C8696;">Memeriksa akses...</div>

    <div id="adminKonten" style="display:none;">

      <div class="admin-tabs">
        <button class="admin-tab-btn is-active" data-tab="pengguna">Pengguna</button>
        <button class="admin-tab-btn" data-tab="buku">Kelola Buku <span id="badgeBukuPending" class="admin-tab-badge" style="display:none;">0</span></button>
        <button class="admin-tab-btn" data-tab="transaksi">Transaksi</button>
      </div>

      <div id="tabPengguna" class="admin-tab-panel">
        <div id="daftarPengguna"><p style="color:#7C8696;">Memuat data pengguna...</p></div>
      </div>

      <div id="tabBuku" class="admin-tab-panel" style="display:none;">
        <div style="margin-bottom:16px;">
          <input type="text" id="cariBuku" placeholder="Cari judul buku..." class="admin-search-input">
        </div>
        <div id="daftarBukuPending"><p style="color:#7C8696;">Memuat buku...</p></div>
      </div>

      <div id="tabTransaksi" class="admin-tab-panel" style="display:none;">
        <div style="margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap;" id="filterTransaksi">
          <button class="admin-filter-btn is-active" data-status="">Semua</button>
          <button class="admin-filter-btn" data-status="menunggu">Menunggu</button>
          <button class="admin-filter-btn" data-status="selesai">Selesai</button>
          <button class="admin-filter-btn" data-status="dibatalkan">Dibatalkan</button>
        </div>
        <div id="daftarTransaksi"><p style="color:#7C8696;">Memuat transaksi...</p></div>
      </div>

    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

<style>
.admin-tabs{display:flex;gap:8px;border-bottom:1.5px solid #D7DEE8;margin-bottom:24px;flex-wrap:wrap;}
.admin-tab-btn{
  padding:11px 18px;background:none;border:none;border-bottom:2.5px solid transparent;
  font-family:'IBM Plex Mono',monospace;font-size:.8rem;letter-spacing:.03em;text-transform:uppercase;
  color:#7C8696;cursor:pointer;display:flex;align-items:center;gap:8px;
}
.admin-tab-btn.is-active{color:#15315C;border-bottom-color:#15315C;}
.admin-tab-badge{background:#C92A2A;color:#fff;border-radius:999px;font-size:.65rem;padding:1px 7px;}
.admin-filter-btn{
  padding:6px 14px;border:1.5px solid #D7DEE8;border-radius:999px;background:#fff;color:#515A6B;
  font-family:'IBM Plex Mono',monospace;font-size:.72rem;cursor:pointer;
}
.admin-filter-btn.is-active{background:#15315C;border-color:#15315C;color:#fff;}
.admin-card{
  display:flex;gap:14px;align-items:center;padding:16px;border:1.5px solid #D7DEE8;
  border-radius:12px;background:#fff;margin-bottom:12px;flex-wrap:wrap;
}
.admin-mini-cover{width:48px;height:64px;object-fit:cover;border-radius:6px;flex-shrink:0;}
.admin-badge{font-family:'IBM Plex Mono',monospace;font-size:.68rem;padding:4px 10px;border-radius:4px;white-space:nowrap;}
.admin-table-head{display:flex;gap:14px;padding:0 16px 8px;color:#7C8696;font-size:.7rem;
  font-family:'IBM Plex Mono',monospace;text-transform:uppercase;letter-spacing:.03em;}
@media (max-width:720px){ .admin-table-head{display:none;} }
.admin-search-input{
  width:100%;max-width:340px;padding:10px 14px;border:1.5px solid #D7DEE8;border-radius:8px;
  font-family:'IBM Plex Mono',monospace;font-size:.82rem;color:#15315C;
}
.admin-lock-badge{display:inline-flex;align-items:center;gap:5px;font-size:.72rem;color:#7C8696;}
.admin-form-label{display:block;font-size:.72rem;font-family:'IBM Plex Mono',monospace;
  text-transform:uppercase;letter-spacing:.03em;color:#7C8696;margin:0 0 5px;}
.admin-form-input{
  width:100%;padding:9px 12px;border:1.5px solid #D7DEE8;border-radius:7px;
  font-size:.85rem;color:#15315C;font-family:inherit;margin-bottom:14px;
}
</style>

<script>
const STATUS_PESANAN_STYLE = {
  menunggu   : { bg:'#F2A93B22', color:'#F2A93B', label:'Menunggu' },
  selesai    : { bg:'#15315C22', color:'#15315C', label:'Selesai' },
  dibatalkan : { bg:'#C92A2A22', color:'#C92A2A', label:'Dibatalkan' },
};
const STATUS_BUKU_STYLE = {
  menunggu_validasi : { bg:'#F2A93B22', color:'#F2A93B', label:'Menunggu Validasi' },
  tersedia          : { bg:'#2F7A4622', color:'#2F7A46', label:'Tersedia' },
  terjual           : { bg:'#15315C22', color:'#15315C', label:'Terjual' },
  ditolak           : { bg:'#C92A2A22', color:'#C92A2A', label:'Ditolak' },
  ditarik           : { bg:'#7C869622', color:'#7C8696', label:'Ditarik' },
};
let KATEGORI_CACHE = null;

// ── Gerbang akses: hanya admin yang boleh lihat halaman ini ───
(function cekAksesAdmin() {
  const user = getUser();
  const cek  = document.getElementById('adminCekAkses');
  const isi  = document.getElementById('adminKonten');

  if (!sudahLogin() || !user) {
    window.location.href = 'login.php';
    return;
  }
  if (user.role !== 'admin') {
    cek.innerHTML = '<div class="empty-state"><h3 style="font-family:var(--font-display);">Khusus Admin</h3>' +
      '<p>Halaman ini hanya bisa diakses oleh admin.</p>' +
      '<a class="btn btn-dark" href="index.php" style="margin-top:14px;">Kembali ke Beranda</a></div>';
    return;
  }

  cek.style.display = 'none';
  isi.style.display  = 'block';
  muatPengguna();
  muatBukuPending();
  muatTransaksi('');
})();

// ── Tab switching ──────────────────────────────────────────────
document.querySelectorAll('.admin-tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.admin-tab-btn').forEach(b => b.classList.remove('is-active'));
    btn.classList.add('is-active');
    document.querySelectorAll('.admin-tab-panel').forEach(p => p.style.display = 'none');
    document.getElementById('tab' + btn.dataset.tab.charAt(0).toUpperCase() + btn.dataset.tab.slice(1)).style.display = 'block';
  });
});

// ════════════════════════════════════════════════════════════
// TAB 1 — PENGGUNA
// ════════════════════════════════════════════════════════════
async function muatPengguna() {
  const wrap = document.getElementById('daftarPengguna');
  try {
    const list = await apiFetch('api/admin.php?res=pengguna');
    const diriSaya = getUser().id;

    if (!list.length) { wrap.innerHTML = '<p style="color:#7C8696;">Belum ada pengguna.</p>'; return; }

    wrap.innerHTML =
      '<div class="admin-table-head"><span style="flex:2;">Nama</span><span style="flex:2;">Email</span>' +
        '<span style="flex:1;">Role</span><span style="flex:1;">Status</span><span style="flex:2;">Aksi</span></div>' +
      list.map(u => {
        const milikSendiri = u.id == diriSaya;
        return '<div class="admin-card">' +
          '<div style="flex:2;min-width:140px;">' +
            '<h4 style="margin:0 0 2px;">' + u.nama_lengkap + (milikSendiri ? ' <span style="color:#7C8696;font-size:.72rem;">(kamu)</span>' : '') + '</h4>' +
            '<p style="margin:0;font-size:.78rem;color:#7C8696;">' + u.prodi + ' · ' + u.jumlah_buku + ' buku · ' + u.jumlah_pesanan + ' pesanan</p>' +
          '</div>' +
          '<div style="flex:2;min-width:160px;font-size:.82rem;color:#515A6B;">' + u.email + '<br>' + u.no_whatsapp + '</div>' +
          '<div style="flex:1;min-width:90px;">' +
            '<span class="admin-badge" style="background:' + (u.role === 'admin' ? '#15315C22' : '#D7DEE822') + ';color:' + (u.role === 'admin' ? '#15315C' : '#515A6B') + ';">' + u.role + '</span>' +
          '</div>' +
          '<div style="flex:1;min-width:90px;">' +
            '<span class="admin-badge" style="background:' + (u.is_aktif == 1 ? '#2F7A4622' : '#C92A2A22') + ';color:' + (u.is_aktif == 1 ? '#2F7A46' : '#C92A2A') + ';">' + (u.is_aktif == 1 ? 'Aktif' : 'Nonaktif') + '</span>' +
          '</div>' +
          '<div style="flex:2;min-width:220px;display:flex;gap:8px;flex-wrap:wrap;">' +
            (milikSendiri ? '<span class="admin-lock-badge">🔒 Akun kamu sendiri</span>' :
              '<button class="btn btn-sm" style="padding:6px 12px;' + (u.is_aktif == 1 ? 'color:#C92A2A;border-color:#C92A2A;' : 'color:#2F7A46;border-color:#2F7A46;') + '" ' +
                'onclick="toggleAktifPengguna(' + u.id + ', ' + (u.is_aktif == 1 ? 'false' : 'true') + ', this)">' +
                (u.is_aktif == 1 ? 'Nonaktifkan' : 'Aktifkan') + '</button>' +
              (u.role === 'admin'
                ? '<span class="admin-lock-badge" title="Role admin bersifat permanen dan tidak bisa diubah siapapun">🔒 Role Terkunci</span>'
                : '<button class="btn btn-sm btn-dark" onclick="toggleRolePengguna(' + u.id + ', \'admin\', this)">Jadikan Admin</button>') +
              '<button class="btn btn-sm" style="padding:6px 12px;color:#C92A2A;border-color:#C92A2A;" onclick="hapusPengguna(' + u.id + ', \'' + u.nama_lengkap.replace(/'/g, "\\'") + '\', this)">Hapus Permanen</button>') +
          '</div>' +
        '</div>';
      }).join('');

  } catch(e) {
    wrap.innerHTML = '<p style="color:#C92A2A;">Gagal memuat pengguna: ' + e.message + '</p>';
  }
}

async function hapusPengguna(id, nama, btn) {
  const ok = await konfirmasi({
    judul: 'Hapus Akun Permanen?',
    pesan: 'Akun "' + nama + '" beserta seluruh buku, pesanan, dan riwayat chat-nya akan dihapus permanen. Tindakan ini TIDAK BISA dibatalkan.',
    teksYa: 'Ya, Hapus Permanen',
    bahaya: true,
  });
  if (!ok) return;
  btn.disabled = true;
  try {
    await apiFetch('api/admin.php?res=pengguna&id=' + id, { method: 'DELETE' });
    tampilkanToast('Akun berhasil dihapus permanen.');
    muatPengguna();
  } catch(e) {
    tampilkanToast('Gagal: ' + e.message);
    btn.disabled = false;
  }
}

async function toggleAktifPengguna(id, aktifkan, btn) {
  const ok = await konfirmasi({
    judul: aktifkan ? 'Aktifkan Pengguna?' : 'Nonaktifkan Pengguna?',
    pesan: aktifkan ? 'Pengguna akan bisa login kembali.' : 'Pengguna tidak akan bisa login sampai diaktifkan lagi.',
    teksYa: aktifkan ? 'Ya, Aktifkan' : 'Ya, Nonaktifkan',
    bahaya: !aktifkan,
  });
  if (!ok) return;
  btn.disabled = true;
  try {
    await apiFetch('api/admin.php?res=pengguna&id=' + id, { method: 'PUT', body: JSON.stringify({ is_aktif: aktifkan }) });
    tampilkanToast(aktifkan ? 'Pengguna diaktifkan.' : 'Pengguna dinonaktifkan.');
    muatPengguna();
  } catch(e) {
    tampilkanToast('Gagal: ' + e.message);
    btn.disabled = false;
  }
}

async function toggleRolePengguna(id, roleBaru, btn) {
  const ok = await konfirmasi({
    judul: 'Ubah Role Pengguna?',
    pesan: 'Role akan diubah menjadi "' + roleBaru + '".',
    teksYa: 'Ya, Ubah',
    bahaya: roleBaru === 'mahasiswa',
  });
  if (!ok) return;
  btn.disabled = true;
  try {
    await apiFetch('api/admin.php?res=pengguna&id=' + id, { method: 'PUT', body: JSON.stringify({ role: roleBaru }) });
    tampilkanToast('Role berhasil diubah.');
    muatPengguna();
  } catch(e) {
    tampilkanToast('Gagal: ' + e.message);
    btn.disabled = false;
  }
}

// ════════════════════════════════════════════════════════════
// TAB 2 — KELOLA BUKU
// ════════════════════════════════════════════════════════════
let cariBukuTimeout = null;
document.getElementById('cariBuku').addEventListener('input', (e) => {
  clearTimeout(cariBukuTimeout);
  cariBukuTimeout = setTimeout(() => muatBukuPending(e.target.value.trim()), 350);
});

async function muatBukuPending(q = '') {
  const wrap  = document.getElementById('daftarBukuPending');
  const badge = document.getElementById('badgeBukuPending');
  try {
    const qs   = q ? ('&q=' + encodeURIComponent(q)) : '';
    const list = await apiFetch('api/admin.php?res=buku' + qs);

    const jumlahPending = list.filter(b => b.status === 'menunggu_validasi').length;
    if (jumlahPending > 0) {
      badge.textContent = jumlahPending;
      badge.style.display = 'inline-block';
    } else {
      badge.style.display = 'none';
    }

    if (!list.length) {
      wrap.innerHTML = '<div class="empty-state"><h3 style="font-family:var(--font-display);">Tidak ada buku</h3>' +
        '<p>' + (q ? 'Tidak ada hasil untuk pencarian ini.' : 'Belum ada buku di database.') + '</p></div>';
      return;
    }

    wrap.innerHTML = list.map(b => {
      const cover = b.foto_utama
        ? '<img src="uploads/buku/' + b.foto_utama + '" alt="' + b.judul + '" class="admin-mini-cover">'
        : '<div class="admin-mini-cover" style="background:#15315C;"></div>';
      const st = STATUS_BUKU_STYLE[b.status] || STATUS_BUKU_STYLE['tersedia'];
      const pending = b.status === 'menunggu_validasi';

      return '<div class="admin-card" data-buku=\'' + JSON.stringify(b).replace(/'/g, '&apos;') + '\'>' +
        cover +
        '<div style="flex:2;min-width:180px;">' +
          '<h4 style="margin:0 0 2px;">' + b.judul + '</h4>' +
          '<p style="margin:0;font-size:.8rem;color:#515A6B;">' + b.penulis + ' · ' + b.tahun_cetak + ' · ' + b.kategori_nama + '</p>' +
          '<p style="margin:2px 0 0;font-size:.78rem;color:#7C8696;">Penjual: ' + b.penjual + ' · Stok: ' + b.stok + '</p>' +
        '</div>' +
        '<div style="flex:1;min-width:100px;font-family:\'IBM Plex Mono\',monospace;font-weight:600;color:#15315C;">' + formatRupiah(b.harga) + '</div>' +
        '<div style="min-width:120px;"><span class="admin-badge" style="background:' + st.bg + ';color:' + st.color + ';">' + st.label + '</span></div>' +
        '<div style="display:flex;gap:8px;flex-wrap:wrap;">' +
          '<button class="btn btn-sm btn-dark" onclick="bukaEditBuku(this)">Edit</button>' +
          (pending ? '<button class="btn btn-sm btn-dark" onclick="validasiBuku(' + b.id + ', \'tersedia\', this)">Setujui</button>' +
            '<button class="btn btn-sm" style="color:#C92A2A;border-color:#C92A2A;" onclick="validasiBuku(' + b.id + ', \'ditolak\', this)">Tolak</button>' : '') +
          '<button class="btn btn-sm" style="color:#C92A2A;border-color:#C92A2A;" onclick="hapusBuku(' + b.id + ', \'' + b.judul.replace(/'/g, "\\'") + '\', this)">Hapus</button>' +
        '</div>' +
      '</div>';
    }).join('');

  } catch(e) {
    wrap.innerHTML = '<p style="color:#C92A2A;">Gagal memuat buku: ' + e.message + '</p>';
  }
}

async function validasiBuku(id, statusBaru, btn) {
  const setuju = statusBaru === 'tersedia';
  const ok = await konfirmasi({
    judul: setuju ? 'Setujui Buku Ini?' : 'Tolak Buku Ini?',
    pesan: setuju ? 'Buku akan langsung tampil di katalog publik.' : 'Buku tidak akan tampil di katalog. Penjual tetap bisa mengedit & mengunggah ulang.',
    teksYa: setuju ? 'Ya, Setujui' : 'Ya, Tolak',
    bahaya: !setuju,
  });
  if (!ok) return;
  btn.disabled = true;
  try {
    await apiFetch('api/buku.php?id=' + id, { method: 'PUT', body: JSON.stringify({ status: statusBaru }) });
    tampilkanToast(setuju ? 'Buku disetujui & tampil di katalog.' : 'Buku ditolak.');
    muatBukuPending(document.getElementById('cariBuku').value.trim());
  } catch(e) {
    tampilkanToast('Gagal: ' + e.message);
    btn.disabled = false;
  }
}

async function hapusBuku(id, judul, btn) {
  const ok = await konfirmasi({
    judul: 'Hapus Buku Ini?',
    pesan: 'Buku "' + judul + '" akan dihapus dari katalog dan tidak lagi tampil untuk pembeli. Penjual tetap bisa melihatnya di daftar buku miliknya.',
    teksYa: 'Ya, Hapus',
    bahaya: true,
  });
  if (!ok) return;
  btn.disabled = true;
  try {
    await apiFetch('api/buku.php?id=' + id, { method: 'DELETE' });
    tampilkanToast('Buku berhasil dihapus dari katalog.');
    muatBukuPending(document.getElementById('cariBuku').value.trim());
  } catch(e) {
    tampilkanToast('Gagal menghapus: ' + e.message);
    btn.disabled = false;
  }
}

// ── Modal edit detail buku ─────────────────────────────────────
async function bukaEditBuku(btn) {
  const b = JSON.parse(btn.closest('.admin-card').dataset.buku.replace(/&apos;/g, "'"));

  if (!KATEGORI_CACHE) {
    try { KATEGORI_CACHE = await apiFetch('api/kategori.php'); } catch(e) { KATEGORI_CACHE = []; }
  }
  const opsiKategori = KATEGORI_CACHE.map(k =>
    '<option value="' + k.id + '" ' + (k.id == b.kategori_id ? 'selected' : '') + '>' + k.nama + '</option>'
  ).join('');

  const lama = document.getElementById('pbEditOverlay');
  if (lama) lama.remove();

  const overlay = document.createElement('div');
  overlay.id = 'pbEditOverlay';
  overlay.style.cssText = 'position:fixed;inset:0;background:rgba(21,49,92,.55);backdrop-filter:blur(3px);' +
    'z-index:1000;display:flex;align-items:center;justify-content:center;padding:20px;overflow-y:auto;';

  overlay.innerHTML =
    '<div style="background:#fff;border-radius:12px;max-width:480px;width:100%;padding:26px 24px;max-height:90vh;overflow-y:auto;">' +
      '<h3 style="margin:0 0 18px;font-family:var(--font-display);font-size:1.15rem;color:#15315C;">Edit Detail Buku</h3>' +
      '<label class="admin-form-label">Judul</label><input class="admin-form-input" id="editJudul" value="' + b.judul.replace(/"/g,'&quot;') + '">' +
      '<label class="admin-form-label">Penulis</label><input class="admin-form-input" id="editPenulis" value="' + b.penulis.replace(/"/g,'&quot;') + '">' +
      '<div style="display:flex;gap:12px;">' +
        '<div style="flex:1;"><label class="admin-form-label">Tahun Cetak</label><input type="number" class="admin-form-input" id="editTahun" value="' + b.tahun_cetak + '"></div>' +
        '<div style="flex:1;"><label class="admin-form-label">Stok</label><input type="number" min="0" class="admin-form-input" id="editStok" value="' + b.stok + '"></div>' +
      '</div>' +
      '<label class="admin-form-label">Kategori</label><select class="admin-form-input" id="editKategori">' + opsiKategori + '</select>' +
      '<label class="admin-form-label">Harga (Rp)</label><input type="number" class="admin-form-input" id="editHarga" value="' + b.harga + '">' +
      '<label class="admin-form-label">Deskripsi</label>' +
      '<textarea class="admin-form-input" id="editDeskripsi" rows="3">' + (b.deskripsi || '') + '</textarea>' +
      '<div style="display:flex;gap:10px;justify-content:flex-end;margin-top:6px;">' +
        '<button id="editBatal" style="padding:9px 16px;border-radius:8px;border:1.5px solid #D7DEE8;background:#fff;color:#515A6B;font-family:\'IBM Plex Mono\',monospace;font-size:.8rem;cursor:pointer;">Batal</button>' +
        '<button id="editSimpan" class="btn btn-dark" style="padding:9px 18px;">Simpan Perubahan</button>' +
      '</div>' +
    '</div>';

  document.body.appendChild(overlay);
  document.getElementById('editBatal').onclick = () => overlay.remove();
  overlay.addEventListener('click', (e) => { if (e.target === overlay) overlay.remove(); });

  document.getElementById('editSimpan').onclick = async () => {
    const payload = {
      judul       : document.getElementById('editJudul').value.trim(),
      penulis     : document.getElementById('editPenulis').value.trim(),
      tahun_cetak : parseInt(document.getElementById('editTahun').value, 10),
      stok        : parseInt(document.getElementById('editStok').value, 10),
      kategori_id : parseInt(document.getElementById('editKategori').value, 10),
      harga       : parseInt(document.getElementById('editHarga').value, 10),
      deskripsi   : document.getElementById('editDeskripsi').value.trim(),
    };
    const simpanBtn = document.getElementById('editSimpan');
    simpanBtn.disabled = true;
    simpanBtn.textContent = 'Menyimpan...';
    try {
      await apiFetch('api/buku.php?id=' + b.id, { method: 'PUT', body: JSON.stringify(payload) });
      tampilkanToast('Detail buku berhasil diperbarui.');
      overlay.remove();
      muatBukuPending(document.getElementById('cariBuku').value.trim());
    } catch(e) {
      tampilkanToast('Gagal menyimpan: ' + e.message);
      simpanBtn.disabled = false;
      simpanBtn.textContent = 'Simpan Perubahan';
    }
  };
}

// ════════════════════════════════════════════════════════════
// TAB 3 — TRANSAKSI
// ════════════════════════════════════════════════════════════
document.querySelectorAll('.admin-filter-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.admin-filter-btn').forEach(b => b.classList.remove('is-active'));
    btn.classList.add('is-active');
    muatTransaksi(btn.dataset.status);
  });
});

async function muatTransaksi(status) {
  const wrap = document.getElementById('daftarTransaksi');
  wrap.innerHTML = '<p style="color:#7C8696;">Memuat transaksi...</p>';
  try {
    const qs   = status ? ('&status=' + encodeURIComponent(status)) : '';
    const list = await apiFetch('api/admin.php?res=transaksi' + qs);

    if (!list.length) { wrap.innerHTML = '<p style="color:#7C8696;">Tidak ada transaksi.</p>'; return; }

    wrap.innerHTML =
      '<div class="admin-table-head"><span style="flex:2;">Kode / Buku</span><span style="flex:2;">Pembeli → Penjual</span>' +
        '<span style="flex:1;">Total</span><span style="flex:1;">Status</span><span style="flex:2;">Aksi</span></div>' +
      list.map(t => {
        const st = STATUS_PESANAN_STYLE[t.status] || STATUS_PESANAN_STYLE['menunggu'];
        const aksi = [];
        if (t.status !== 'selesai')    aksi.push('<button class="btn btn-sm btn-dark" onclick="ubahStatusTransaksi(' + t.id + ', \'selesai\', this)">Tandai Selesai</button>');
        if (t.status !== 'dibatalkan') aksi.push('<button class="btn btn-sm" style="color:#C92A2A;border-color:#C92A2A;" onclick="ubahStatusTransaksi(' + t.id + ', \'dibatalkan\', this)">Batalkan</button>');
        if (t.status !== 'menunggu')   aksi.push('<button class="btn btn-sm" onclick="ubahStatusTransaksi(' + t.id + ', \'menunggu\', this)">Kembalikan ke Menunggu</button>');

        return '<div class="admin-card">' +
          '<div style="flex:2;min-width:160px;">' +
            '<p style="margin:0;font-family:\'IBM Plex Mono\',monospace;font-size:.7rem;color:#7C8696;">' + (t.kode_pesanan || '-') + '</p>' +
            '<h4 style="margin:2px 0;">' + t.judul + '</h4>' +
          '</div>' +
          '<div style="flex:2;min-width:160px;font-size:.82rem;color:#515A6B;">' + t.nama_pembeli + ' → ' + t.nama_penjual + '</div>' +
          '<div style="flex:1;min-width:90px;font-family:\'IBM Plex Mono\',monospace;font-weight:600;color:#15315C;">' + formatRupiah(t.harga_saat_beli) + '</div>' +
          '<div style="flex:1;min-width:100px;">' +
            '<span class="admin-badge" style="background:' + st.bg + ';color:' + st.color + ';">' + st.label + '</span>' +
          '</div>' +
          '<div style="flex:2;min-width:160px;display:flex;gap:8px;flex-wrap:wrap;">' + aksi.join('') + '</div>' +
        '</div>';
      }).join('');

  } catch(e) {
    wrap.innerHTML = '<p style="color:#C92A2A;">Gagal memuat transaksi: ' + e.message + '</p>';
  }
}

async function ubahStatusTransaksi(id, statusBaru, btn) {
  const label = { selesai: 'Selesai', dibatalkan: 'Dibatalkan', menunggu: 'Menunggu' }[statusBaru];
  const ok = await konfirmasi({
    judul: 'Ubah Status Transaksi?',
    pesan: 'Status transaksi akan diubah menjadi "' + label + '".',
    teksYa: 'Ya, Ubah',
    bahaya: statusBaru === 'dibatalkan',
  });
  if (!ok) return;
  btn.disabled = true;
  try {
    await apiFetch('api/pesanan.php?id=' + id, { method: 'PUT', body: JSON.stringify({ status: statusBaru }) });
    tampilkanToast('Status transaksi diperbarui.');
    const aktifFilter = document.querySelector('.admin-filter-btn.is-active').dataset.status;
    muatTransaksi(aktifFilter);
  } catch(e) {
    tampilkanToast('Gagal: ' + e.message);
    btn.disabled = false;
  }
}
</script>
