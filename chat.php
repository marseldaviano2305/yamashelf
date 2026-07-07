<?php
$base_url     = '.';
$page_title   = 'Chat Pesanan';
$current_page = 'chat';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';

// Dipakai untuk menentukan tampilan awal di mobile: kalau ada ?id=,
// langsung tampilkan panel chat; kalau tidak, tampilkan daftar dulu.
$ada_id_awal = isset($_GET['id']) && (int)$_GET['id'] > 0;
?>

<style>
body { opacity: 1; }

/* ═══════════════════════════ SHELL 2 KOLOM ═══════════════════════════ */
.chatapp-wrap { padding: 22px 0 48px; }
.chatapp {
  display: grid;
  grid-template-columns: 320px 1fr;
  /* PENTING: baris grid harus dipaksa 1fr + minmax(0,...), kalau tidak
     baris grid default "auto" tidak benar-benar membatasi tinggi child-nya
     ke tinggi container walau container sudah punya max-height — akibatnya
     chat-main membesar mengikuti isi pesan alih-alih di-scroll sendiri,
     dan kolom input pesan terdorong keluar layar (harus scroll seluruh
     halaman, bukan cuma jendela chat-nya). */
  grid-template-rows: minmax(0, 1fr);
  height: 78vh;
  background: #fff;
  border: 1.5px solid #D7DEE8;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: var(--shadow-card, 0 2px 0 rgba(21,49,92,.08), 0 10px 20px -12px rgba(21,49,92,.25));
}
.chat-sidebar, .chat-main { min-height: 0; } /* biar overflow-y:auto di dalamnya benar-benar jalan */

/* ── SIDEBAR (riwayat chat, kaya beranda WA) ── */
.chat-sidebar {
  display: flex;
  flex-direction: column;
  background: #0F2747;
  border-right: 1.5px solid #28447A;
  min-width: 0;
}
.chat-sidebar-head {
  padding: 18px 18px 14px;
  border-bottom: 1px solid #1D3B68;
  flex-shrink: 0;
}
.chat-sidebar-head h2 {
  margin: 0 0 12px;
  color: #FFFFFF;
  font-family: var(--font-display);
  font-size: 1.15rem;
  letter-spacing: .02em;
}
.chat-search { position: relative; }
.chat-search input {
  width: 100%;
  background: #15315C;
  border: 1.5px solid #28447A;
  border-radius: 8px;
  padding: 8px 12px 8px 34px;
  color: #E3E9F2;
  font-family: var(--font-mono);
  font-size: .78rem;
  outline: none;
}
.chat-search input::placeholder { color: #7C8696; }
.chat-search input:focus { border-color: #F2A93B; }
.chat-search svg {
  position: absolute; left: 10px; top: 50%; transform: translateY(-50%);
  pointer-events: none;
}

.chat-list { flex: 1; min-height: 0; overflow-y: auto; padding: 6px 0; }
.chat-list::-webkit-scrollbar { width: 6px; }
.chat-list::-webkit-scrollbar-thumb { background: #28447A; border-radius: 3px; }

.chat-list-empty, .chat-list-loading {
  padding: 28px 18px; text-align: center; color: #7C8696;
  font-size: .82rem; font-family: var(--font-mono);
}

.chat-item {
  display: flex; align-items: center; gap: 12px;
  padding: 11px 16px; cursor: pointer;
  border-bottom: 1px solid #14294B;
  border-left: 3px solid transparent;
  transition: background .12s ease;
  text-decoration: none;
}
.chat-item:hover { background: #15315C; }
.chat-item.active { background: #15315C; border-left-color: #F2A93B; }

.chat-avatar {
  width: 42px; height: 42px; border-radius: 50%; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  color: #fff; font-family: var(--font-display); font-size: 1rem;
}

.chat-item-body { min-width: 0; flex: 1; }
.chat-item-top { display: flex; justify-content: space-between; align-items: baseline; gap: 6px; }
.chat-item-nama {
  color: #FFFFFF; font-size: .87rem; font-weight: 600;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.chat-item-jam {
  color: #7C8696; font-size: .66rem; font-family: var(--font-mono); white-space: nowrap; flex-shrink: 0;
}
.chat-item-bawah { display: flex; justify-content: space-between; align-items: center; gap: 6px; margin-top: 3px; }
.chat-item-preview {
  color: #93A0B4; font-size: .78rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.chat-item.unread .chat-item-preview { color: #E3E9F2; font-weight: 600; }
.chat-item-buku {
  color: #566378; font-size: .68rem; font-family: var(--font-mono);
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 1px;
}
.chat-item-badge {
  background: #F2A93B; color: #15315C; font-family: var(--font-mono); font-weight: 700;
  font-size: .66rem; min-width: 18px; height: 18px; border-radius: 999px;
  display: flex; align-items: center; justify-content: center; padding: 0 5px; flex-shrink: 0;
}

/* ── PANEL KANAN ── */
.chat-main { display: flex; flex-direction: column; min-width: 0; background: #F5F8FC; }

.chat-empty-state {
  flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;
  gap: 10px; color: #7C8696; padding: 20px; text-align: center;
}
.chat-empty-state h3 { margin: 6px 0 0; color: #15315C; font-family: var(--font-display); font-size: 1.1rem; }
.chat-empty-state p { margin: 0; font-size: .85rem; max-width: 320px; }

#chatLoading { display: flex; flex-direction: column; align-items: center; justify-content: center; flex: 1; gap: 18px; }
@keyframes pb-spin { to { transform: rotate(360deg); } }
.pb-spinner { width: 38px; height: 38px; border: 3px solid #E3E9F2; border-top-color: #15315C; border-radius: 50%; animation: pb-spin .8s linear infinite; }

#chatKonten { display: none; flex-direction: column; flex: 1; min-height: 0; }

.chat-btn-back {
  display: none;
  background: none; border: none; color: #fff; cursor: pointer;
  padding: 4px 6px 4px 0; margin-right: 2px; align-items: center;
}

/* ── MOBILE: satu panel per waktu ── */
@media (max-width: 860px) {
  .chatapp { grid-template-columns: 1fr; height: 82vh; }
  .chat-sidebar { border-right: none; }
  .chatapp.tampilkan-chat .chat-sidebar { display: none; }
  .chatapp:not(.tampilkan-chat) .chat-main { display: none; }
  .chat-btn-back { display: flex; }
}
</style>

<section class="page-header">
  <div class="container">
    <span class="breadcrumb"><a href="index.php">Beranda</a> / Chat</span>
    <h1>Pesan</h1>
    <p>Semua percakapan jual-beli buku kamu, dalam satu tempat.</p>
  </div>
</section>

<section class="chatapp-wrap">
  <div class="container">

    <div class="chatapp <?= $ada_id_awal ? 'tampilkan-chat' : '' ?>" id="chatApp">

      <!-- ═══ SIDEBAR: RIWAYAT CHAT ═══ -->
      <aside class="chat-sidebar">
        <div class="chat-sidebar-head">
          <h2>Pesan</h2>
          <div class="chat-search">
            <svg width="14" height="14" fill="none" stroke="#7C8696" stroke-width="2" viewBox="0 0 24 24">
              <circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="text" id="cariChat" placeholder="Cari nama atau judul buku..." oninput="filterDaftarChat(this.value)">
          </div>
        </div>
        <div class="chat-list" id="daftarChat">
          <p class="chat-list-loading">Memuat percakapan...</p>
        </div>
      </aside>

      <!-- ═══ PANEL CHAT ═══ -->
      <main class="chat-main" id="chatMain">

        <!-- Ditampilkan kalau belum pilih percakapan -->
        <div class="chat-empty-state" id="chatEmptyState" style="display:none;">
          <svg width="52" height="52" fill="none" stroke="#B7C2D4" stroke-width="1.5" viewBox="0 0 24 24">
            <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
          </svg>
          <h3>Pilih percakapan</h3>
          <p>Pilih salah satu chat di sebelah kiri untuk mulai diskusi soal serah terima buku.</p>
        </div>

        <!-- GSAP LOADING STATE (percakapan sedang dimuat) -->
        <div id="chatLoading" style="display:none;">
          <div class="pb-spinner"></div>
          <p style="color:#7C8696;font-family:'IBM Plex Mono',monospace;font-size:.8rem;letter-spacing:.05em;">Memuat percakapan...</p>
        </div>

        <!-- KONTEN CHAT AKTIF -->
        <div id="chatKonten">

          <!-- Header percakapan -->
          <div style="background:#15315C;padding:12px 18px;display:flex;align-items:center;gap:10px;flex-shrink:0;">
            <button class="chat-btn-back" onclick="location.href='chat.php'" title="Kembali ke daftar">
              <svg width="20" height="20" fill="none" stroke="#fff" stroke-width="2" viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            </button>
            <div id="chatAvatar" class="chat-avatar" style="width:36px;height:36px;font-size:.85rem;flex-shrink:0;"></div>
            <div style="min-width:0;flex:1;">
              <p id="chatLawanNama" style="margin:0;color:#FFFFFF;font-size:.9rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"></p>
              <p id="chatSubjudul" style="margin:0;color:#93A0B4;font-size:.72rem;font-family:'IBM Plex Mono',monospace;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Serah terima buku kampus</p>
            </div>
          </div>

          <!-- Info Pesanan -->
          <div id="infoPesanan" style="background:#F3F6FB;border-bottom:1px solid #D7DEE8;padding:12px 18px;display:none;flex-shrink:0;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
              <div>
                <span style="font-family:'IBM Plex Mono',monospace;font-size:.68rem;color:#7C8696;letter-spacing:.04em;">KODE PESANAN</span>
                <p id="infoKode" style="margin:2px 0;font-weight:700;font-size:.9rem;"></p>
                <p id="infoJudul" style="margin:0;font-size:.8rem;color:#515A6B;"></p>
              </div>
              <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <span id="infoStatus" style="font-family:'IBM Plex Mono',monospace;font-size:.68rem;padding:4px 10px;border-radius:4px;"></span>
                <button id="btnSelesai" onclick="ubahStatusPesanan('selesai')"
                   style="display:none;padding:6px 12px;background:#15315C;color:#fff;border:none;border-radius:6px;
                          font-size:.72rem;font-family:'IBM Plex Mono',monospace;cursor:pointer;">
                  Tandai Selesai
                </button>
                <button id="btnBatalkan" onclick="ubahStatusPesanan('dibatalkan')"
                   style="display:none;padding:6px 12px;background:#fff;color:#C92A2A;border:1.5px solid #C92A2A;border-radius:6px;
                          font-size:.72rem;font-family:'IBM Plex Mono',monospace;cursor:pointer;">
                  Batalkan Pesanan
                </button>
                <a id="btnWAPenjual" href="#" target="_blank" rel="noopener"
                   style="display:none;padding:6px 12px;background:#25D366;color:#fff;border-radius:6px;
                          font-size:.72rem;font-family:'IBM Plex Mono',monospace;text-decoration:none;
                          align-items:center;gap:5px;">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M20.5 3.5A12 12 0 003.5 20.5L2 22l1.5-5.5A12 12 0 1020.5 3.5z"/></svg>
                  WA Penjual
                </a>
              </div>
            </div>
          </div>

          <!-- Jendela Chat -->
          <div id="chatBody" style="flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:10px;min-height:0;"></div>

          <div style="border-top:1.5px solid #E3E9F2;padding:12px 14px;display:flex;gap:10px;background:#fff;flex-shrink:0;">
            <input id="inputPesan" type="text" placeholder="Ketik pesan..."
              style="flex:1;border:1.5px solid #D7DEE8;border-radius:8px;padding:9px 14px;
                     font-family:'IBM Plex Mono',monospace;font-size:.82rem;outline:none;background:#F5F8FC;"
              onkeydown="if(event.key==='Enter'&&!event.shiftKey){kirimPesan();event.preventDefault();}">
            <button onclick="kirimPesan()"
              style="background:#15315C;color:#FFFFFF;border:none;border-radius:8px;
                     padding:9px 18px;cursor:pointer;font-family:'IBM Plex Mono',monospace;
                     font-size:.8rem;letter-spacing:.03em;white-space:nowrap;">
              Kirim
            </button>
          </div>
        </div><!-- /chatKonten -->

      </main>
    </div><!-- /chatapp -->

  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script>
const params     = new URLSearchParams(window.location.search);
const PESANAN_ID = parseInt(params.get('id') || '0');
let SAYA_ID        = 0;
let lastMsgId      = 0;
let STATUS_PESANAN = 'menunggu';
let SAYA_PEMBELI   = false;
let DAFTAR_CHAT    = [];
const PESAN_TERLIHAT = new Set(); // anti-duplikat kalau SSE reconnect & kirim ulang pesan yang sama

// Dieksekusi sinkron saat script ini di-parse — SEBELUM DOMContentLoaded
// terpicu, jadi kebaca duluan oleh main.js waktu dia mau membuka koneksi
// realtime umum di DOMContentLoaded-nya sendiri (lihat mulaiRealtimeEvents
// di main.js). Kalau ada id percakapan di URL, kita akan buka ULANG
// koneksi realtime khusus untuk percakapan ini begitu data awal selesai
// dimuat (lihat akhir fungsi inisialisasi()).
window.SSE_PESANAN_ID = PESANAN_ID || null;

const statusStyle = {
  menunggu   : { bg:'#F2A93B22', color:'#F2A93B', label:'Menunggu' },
  selesai    : { bg:'#15315C22', color:'#15315C', label:'Selesai' },
  dibatalkan : { bg:'#C92A2A22', color:'#C92A2A', label:'Dibatalkan' },
};

const PALET_AVATAR = ['#15315C', '#8A4FBF', '#2E8B7A', '#C4600F', '#3C6E9E', '#A34E7A', '#4E7A3C'];
function warnaAvatar(nama) {
  let h = 0;
  for (let i = 0; i < (nama || '').length; i++) h = nama.charCodeAt(i) + ((h << 5) - h);
  return PALET_AVATAR[Math.abs(h) % PALET_AVATAR.length];
}
function inisial(nama) {
  return (nama || '?').trim().charAt(0).toUpperCase();
}

/* ════════════════════════════════════════════════════════════
   SIDEBAR — DAFTAR PERCAKAPAN (kaya beranda chat WA)
   ════════════════════════════════════════════════════════════ */
function formatJamSingkat(str) {
  const d = new Date(str);
  const sekarang = new Date();
  const samaHari = d.toDateString() === sekarang.toDateString();
  if (samaHari) return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
  const kemarin = new Date(sekarang); kemarin.setDate(kemarin.getDate() - 1);
  if (d.toDateString() === kemarin.toDateString()) return 'Kemarin';
  return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
}

async function muatDaftarChat() {
  // Dipakai HANYA untuk load pertama kali (sebelum koneksi realtime
  // aktif). Setelah itu, sidebar ini di-update langsung lewat event
  // 'chatlist' dari SSE — lihat window.onChatListRealtime di bawah.
  const wrap = document.getElementById('daftarChat');
  try {
    const data = await apiFetch('api/chat.php');
    DAFTAR_CHAT = data.data || [];
    renderDaftarChat(DAFTAR_CHAT);
  } catch (e) {
    if (wrap) wrap.innerHTML = '<p class="chat-list-loading" style="color:#E8741A;">' + e.message + '</p>';
  }
}

// ── Dipanggil oleh main.js setiap kali server SSE mengirim event
//    'chatlist' (ada percakapan baru/berubah pada akun ini) ──────
window.onChatListRealtime = function (list) {
  DAFTAR_CHAT = list || [];
  renderDaftarChat(DAFTAR_CHAT);
};

// ── Dipanggil oleh main.js setiap kali server SSE mengirim event
//    'message' (ada pesan baru masuk pada percakapan yang lagi dibuka) ──
window.onNewChatMessage = function (msg) {
  if (!msg || !msg.id || PESAN_TERLIHAT.has(msg.id)) return;
  PESAN_TERLIHAT.add(msg.id);
  renderPesan([msg], true);
  if (msg.id > lastMsgId) lastMsgId = msg.id;
};

function renderDaftarChat(list) {
  const wrap = document.getElementById('daftarChat');
  if (!wrap) return;
  if (!list.length) {
    wrap.innerHTML = '<p class="chat-list-empty">Belum ada percakapan.<br>Chat akan muncul setelah ada transaksi jual-beli.</p>';
    return;
  }
  wrap.innerHTML = list.map(c => {
    const aktif   = (c.pesanan_id === PESANAN_ID);
    const unread  = c.belum_dibaca > 0;
    let preview   = c.pesan_terakhir ? escHtml(c.pesan_terakhir) : 'Belum ada pesan';
    if (c.pesan_terakhir && c.pesan_terakhir_dari_saya) preview = 'Kamu: ' + preview;
    return (
      '<a class="chat-item' + (aktif ? ' active' : '') + (unread ? ' unread' : '') + '" href="chat.php?id=' + c.pesanan_id + '">' +
        '<div class="chat-avatar" style="background:' + warnaAvatar(c.lawan_nama) + ';">' + inisial(c.lawan_nama) + '</div>' +
        '<div class="chat-item-body">' +
          '<div class="chat-item-top">' +
            '<span class="chat-item-nama">' + escHtml(c.lawan_nama || 'Pengguna') + '</span>' +
            '<span class="chat-item-jam">' + formatJamSingkat(c.pesan_terakhir_pada) + '</span>' +
          '</div>' +
          '<div class="chat-item-bawah">' +
            '<span class="chat-item-preview">' + preview + '</span>' +
            (unread ? '<span class="chat-item-badge">' + c.belum_dibaca + '</span>' : '') +
          '</div>' +
          '<div class="chat-item-buku">📖 ' + escHtml(c.judul || '') + '</div>' +
        '</div>' +
      '</a>'
    );
  }).join('');
}

function filterDaftarChat(kata) {
  const q = kata.trim().toLowerCase();
  if (!q) { renderDaftarChat(DAFTAR_CHAT); return; }
  renderDaftarChat(DAFTAR_CHAT.filter(c =>
    (c.lawan_nama || '').toLowerCase().includes(q) ||
    (c.judul || '').toLowerCase().includes(q)
  ));
}

/* ════════════════════════════════════════════════════════════
   PANEL CHAT AKTIF
   ════════════════════════════════════════════════════════════ */
function sembunyikanSkeleton() {
  const loading = document.getElementById('chatLoading');
  const konten  = document.getElementById('chatKonten');
  if (!loading || !konten) return;
  if (konten.style.display === 'flex') return;

  try {
    if (typeof gsap !== 'undefined') {
      gsap.to(loading, {
        opacity: 0, scale: .92, duration: .22, ease: 'power2.in',
        onComplete: () => {
          loading.style.display = 'none';
          konten.style.display  = 'flex';
          try {
            gsap.fromTo(konten,
              { opacity: 0, y: 18 },
              { opacity: 1, y: 0, duration: .4, ease: 'power3.out', clearProps: 'opacity,transform' }
            );
          } catch (e) { konten.style.opacity = '1'; }
        }
      });
      return;
    }
  } catch (e) { /* fallback ke bawah */ }

  loading.style.display = 'none';
  konten.style.display  = 'flex';
}

async function inisialisasi() {
  if (!sudahLogin()) { window.location.href = 'login.php'; return; }

  muatDaftarChat(); // load pertama; setelahnya sidebar di-update via SSE 'chatlist'

  if (!PESANAN_ID) {
    document.getElementById('chatEmptyState').style.display = 'flex';
    return;
  }

  document.getElementById('chatLoading').style.display = 'flex';
  const mulai = Date.now();

  const failsafe = setTimeout(() => {
    sembunyikanSkeleton();
    const body = document.getElementById('chatBody');
    if (body && !body.innerHTML.trim()) {
      body.innerHTML = '<p style="color:#C92A2A;text-align:center;margin:auto 0;font-size:.85rem;">Gagal memuat percakapan. Coba muat ulang halaman.</p>';
    }
  }, 6000);

  try {
    const data = await apiFetch('api/chat.php?pesanan_id=' + PESANAN_ID);
    const p    = data.pesanan || {};
    SAYA_ID    = data.saya_id || 0;

    const saya_pembeli = (data.saya_nama === p.nama_pembeli);
    const lawanNama    = saya_pembeli ? p.nama_penjual : p.nama_pembeli;

    document.getElementById('chatSubjudul').textContent  = saya_pembeli
      ? 'Diskusi dengan penjual mengenai serah terima.'
      : 'Pembeli ingin membeli buku kamu.';
    document.getElementById('chatLawanNama').textContent = lawanNama || 'Lawan Chat';
    const avatarEl = document.getElementById('chatAvatar');
    avatarEl.textContent = inisial(lawanNama);
    avatarEl.style.background = warnaAvatar(lawanNama);

    document.getElementById('infoPesanan').style.display = 'block';
    document.getElementById('infoKode').textContent  = p.kode_pesanan || '';
    document.getElementById('infoJudul').textContent = p.judul || '';

    const st  = statusStyle[p.status] || statusStyle['menunggu'];
    const stEl = document.getElementById('infoStatus');
    stEl.textContent      = st.label;
    stEl.style.background = st.bg;
    stEl.style.color      = st.color;

    STATUS_PESANAN = p.status;
    SAYA_PEMBELI   = saya_pembeli;
    if (p.status === 'menunggu') {
      document.getElementById('btnBatalkan').style.display = 'inline-block';
      if (saya_pembeli) document.getElementById('btnSelesai').style.display = 'inline-block';
    }

    if (saya_pembeli && p.wa_penjual) {
      const waNo = p.wa_penjual.replace(/\D/g,'').replace(/^0/,'62');
      const teks = encodeURIComponent(
        'Halo ' + p.nama_penjual + ', saya ' + data.saya_nama + ' 📚\n' +
        'Mau tanya soal pesanan buku "' + p.judul + '" (kode: ' + p.kode_pesanan + ').\n' +
        'Bisa kita atur serah terimanya?'
      );
      const btn = document.getElementById('btnWAPenjual');
      btn.href  = 'https://wa.me/' + waNo + '?text=' + teks;
      btn.style.display = 'flex';
    }

    const sisa = 300 - (Date.now() - mulai);
    if (sisa > 0) await new Promise(r => setTimeout(r, sisa));

    sembunyikanSkeleton();
    renderPesan(data.pesan || []);
    (data.pesan || []).forEach(m => PESAN_TERLIHAT.add(m.id));
    if (data.pesan && data.pesan.length)
      lastMsgId = data.pesan[data.pesan.length - 1].id;

    // Buka (ulang) koneksi realtime, kali ini terikat ke percakapan
    // ini secara spesifik — mulai dari sini pesan baru & sidebar
    // ke-update otomatis lewat SSE, tanpa polling/refresh lagi.
    mulaiRealtimeEvents(() => '&pesanan_id=' + PESANAN_ID + '&sejak=' + lastMsgId);

  } catch(e) {
    sembunyikanSkeleton();
    document.getElementById('chatLawanNama').textContent = 'Chat Tidak Ditemukan';
    document.getElementById('chatSubjudul').textContent  = 'Pesanan ini mungkin sudah dihapus atau kadaluarsa.';
    document.getElementById('chatBody').innerHTML =
      '<div style="text-align:center;margin:auto 0;">' +
        '<p style="color:#C92A2A;font-size:.85rem;margin-bottom:10px;">' + e.message + '</p>' +
        '<a href="pesanan.php" style="color:#15315C;font-size:.8rem;text-decoration:underline;">Lihat Riwayat Pesanan Saya</a>' +
      '</div>';
  } finally {
    clearTimeout(failsafe);
  }
}

async function refreshStatusPesanan() {
  try {
    const data = await apiFetch('api/chat.php?pesanan_id=' + PESANAN_ID);
    const p    = data.pesanan || {};
    const st   = statusStyle[p.status] || statusStyle['menunggu'];
    const stEl = document.getElementById('infoStatus');
    stEl.textContent      = st.label;
    stEl.style.background = st.bg;
    stEl.style.color      = st.color;
    STATUS_PESANAN = p.status;

    document.getElementById('btnBatalkan').style.display =
      (p.status === 'menunggu') ? 'inline-block' : 'none';
    document.getElementById('btnSelesai').style.display =
      (p.status === 'menunggu' && SAYA_PEMBELI) ? 'inline-block' : 'none';
  } catch(e) { /* silent */ }
}

async function ubahStatusPesanan(statusBaru) {
  const isDibatalkan = statusBaru === 'dibatalkan';

  const yakin = await konfirmasi({
    judul: isDibatalkan ? 'Batalkan Pesanan?' : 'Tandai Pesanan Selesai?',
    pesan: isDibatalkan
      ? 'Pesanan ini akan dibatalkan dan stok buku dikembalikan. Tindakan ini tidak bisa dibatalkan kembali. Yakin?'
      : 'Pastikan kamu sudah benar-benar menerima buku dari penjual sebelum menandai pesanan sebagai selesai.',
    teksYa: isDibatalkan ? 'Ya, Batalkan' : 'Ya, Sudah Selesai',
    bahaya: isDibatalkan,
  });
  if (!yakin) return;

  try {
    await apiFetch('api/pesanan.php?id=' + PESANAN_ID, {
      method: 'PUT',
      body: JSON.stringify({ status: statusBaru })
    });
    tampilkanToast(isDibatalkan ? 'Pesanan dibatalkan.' : 'Pesanan ditandai selesai.');
    document.getElementById('btnBatalkan').style.display = 'none';
    document.getElementById('btnSelesai').style.display  = 'none';
    refreshStatusPesanan();
  } catch(e) {
    tampilkanToast(e.message);
  }
}

function renderPesan(msgs, tambah = false) {
  const body = document.getElementById('chatBody');
  if (!tambah && msgs.length === 0) {
    body.innerHTML = '<p style="text-align:center;color:#7C8696;font-size:.8rem;margin:auto 0;">Belum ada pesan. Mulai diskusi sekarang!</p>';
    return;
  }
  if (!tambah) body.innerHTML = '';
  msgs.forEach(m => {
    const saya   = (m.pengirim_id == SAYA_ID);
    const waktu  = new Date(m.dibuat_pada).toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit'});
    const bubble = document.createElement('div');
    bubble.style.cssText = 'display:flex;flex-direction:column;align-items:'
      + (saya ? 'flex-end' : 'flex-start') + ';max-width:80%;'
      + (saya ? 'align-self:flex-end;' : 'align-self:flex-start;');
    const nama = saya ? '' :
      '<span style="font-size:.68rem;color:#7C8696;font-family:\'IBM Plex Mono\',monospace;margin-bottom:3px;">'
      + m.nama_pengirim + '</span>';
    bubble.innerHTML = nama
      + '<div style="background:' + (saya ? '#15315C' : '#fff') + ';'
      + 'color:' + (saya ? '#FFFFFF' : '#2E3645') + ';'
      + 'padding:10px 14px;border-radius:' + (saya ? '12px 2px 12px 12px' : '2px 12px 12px 12px') + ';'
      + 'font-size:.85rem;line-height:1.5;max-width:100%;word-break:break-word;'
      + 'border:1.5px solid ' + (saya ? 'transparent' : '#E3E9F2') + ';'
      + 'box-shadow:0 1px 4px rgba(0,0,0,.07);">'
      + escHtml(m.isi) + '</div>'
      + '<span style="font-size:.65rem;color:#7C8696;margin-top:3px;font-family:\'IBM Plex Mono\',monospace;">'
      + waktu + '</span>';
    body.appendChild(bubble);
    if (tambah && typeof gsap !== 'undefined') {
      const saya = (m.pengirim_id == SAYA_ID);
      gsap.from(bubble, {
        opacity: 0, x: saya ? 20 : -20, scale: .92,
        duration: .28, ease: 'back.out(1.5)', clearProps: 'opacity,transform',
      });
    }
  });
  body.scrollTop = body.scrollHeight;
}

async function kirimPesan() {
  const input = document.getElementById('inputPesan');
  const isi   = input.value.trim();
  if (!isi) return;
  input.value = ''; input.disabled = true;
  try {
    const data = await apiFetch('api/chat.php?pesanan_id=' + PESANAN_ID, {
      method: 'POST', body: JSON.stringify({ isi })
    });
    // Cek dulu — event SSE 'message' bisa saja sudah sampai & merender
    // pesan yang sama duluan (server broadcast balik ke pengirim juga)
    // sebelum respons POST ini selesai. Tanpa pengecekan ini pesannya
    // bisa dirender dua kali (dari SSE, lalu dari sini lagi).
    if (!PESAN_TERLIHAT.has(data.id)) {
      PESAN_TERLIHAT.add(data.id);
      renderPesan([data], true);
    }
    lastMsgId = data.id;
    // Sidebar & badge lain akan ikut ke-update sendiri lewat SSE
    // 'chatlist' begitu server mendeteksi pesan baru ini (~1 detik).
  } catch(e) {
    tampilkanToast(e.message);
    input.value = isi;
  } finally {
    input.disabled = false; input.focus();
  }
}

function escHtml(str) {
  return (str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
            .replace(/"/g,'&quot;').replace(/'/g,'&#039;');
}

document.addEventListener('DOMContentLoaded', () => {
  if (typeof gsap !== 'undefined') {
    gsap.from('#chatApp', { opacity: 0, y: 12, duration: .4, ease: 'power2.out' });
  }
  inisialisasi();
});
window.addEventListener('beforeunload', () => {
  if (typeof _sseConn !== 'undefined' && _sseConn) { try { _sseConn.close(); } catch (e) {} }
  if (typeof _sseRetry !== 'undefined' && _sseRetry) { clearTimeout(_sseRetry); }
});
</script>
