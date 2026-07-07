const PB_TOKEN_KEY = 'pb_token';
const PB_USER_KEY  = 'pb_user';

function getToken() {
  return localStorage.getItem(PB_TOKEN_KEY) || sessionStorage.getItem(PB_TOKEN_KEY) || '';
}

function setToken(token, ingat = false) {
  localStorage.removeItem(PB_TOKEN_KEY);
  sessionStorage.removeItem(PB_TOKEN_KEY);

  if (ingat) {
    localStorage.setItem(PB_TOKEN_KEY, token);
  } else {
    sessionStorage.setItem(PB_TOKEN_KEY, token);
  }
}

function setUser(user, ingat = false) {
  const json = JSON.stringify(user);
  localStorage.removeItem(PB_USER_KEY);
  sessionStorage.removeItem(PB_USER_KEY);

  if (ingat) {
    localStorage.setItem(PB_USER_KEY, json);
  } else {
    sessionStorage.setItem(PB_USER_KEY, json);
  }
}

function hapusToken() {
  localStorage.removeItem(PB_TOKEN_KEY);
  localStorage.removeItem(PB_USER_KEY);
  sessionStorage.removeItem(PB_TOKEN_KEY);
  sessionStorage.removeItem(PB_USER_KEY);
}

function getUser() {
  try {
    const raw = localStorage.getItem(PB_USER_KEY) || sessionStorage.getItem(PB_USER_KEY);
    return raw ? JSON.parse(raw) : null;
  } catch(e) { return null; }
}

function sudahLogin() {
  return !!getToken();
}

// ────────────────────────────────────────────────────────────
// HELPER FETCH KE API
// ────────────────────────────────────────────────────────────
async function apiFetch(url, options = {}) {
  const token   = getToken();
  const headers = { 'Content-Type': 'application/json', ...(options.headers || {}) };
  if (token) headers['Authorization'] = 'Bearer ' + token;

  const res = await fetch(url, { ...options, headers });

  // Sesi habis / token tidak valid → arahkan ke login, jangan tampilkan
  // error mentah ke pengguna.
  if (res.status === 401) {
    hapusToken();
    if (!location.pathname.endsWith('login.php')) {
      tampilkanToast('Sesi kamu sudah berakhir. Silakan login kembali.');
      setTimeout(() => window.location.href = 'login.php', 1200);
    }
    throw new Error('Sesi berakhir.');
  }

  const raw = await res.text();
  let data;
  try {
    data = raw ? JSON.parse(raw) : {};
  } catch (e) {
    console.error('Respons API bukan JSON valid:', url, raw);
    throw new Error('Terjadi kesalahan pada server. Silakan coba lagi.');
  }

  if (!res.ok) throw new Error(data.error || 'Terjadi kesalahan.');
  return data;
}

// ────────────────────────────────────────────────────────────
// BADGE KERANJANG
// ────────────────────────────────────────────────────────────
async function perbaruiBadgeKeranjang() {
  const el = document.getElementById('navCartCount');
  if (!el) return;
  if (!sudahLogin()) { el.textContent = '0'; return; }
  try {
    const data = await apiFetch('api/keranjang.php');
    el.textContent = data.jumlah || 0;
  } catch(e) {
    el.textContent = '0';
  }
}

// ────────────────────────────────────────────────────────────
// KERANJANG
// ────────────────────────────────────────────────────────────
async function tambahKeranjang(bukuId, judul, harga, warna) {
  if (!sudahLogin()) {
    tampilkanToast('Silakan login terlebih dahulu.');
    setTimeout(() => window.location.href = 'login.php', 1200);
    return;
  }
  try {
    await apiFetch('api/keranjang.php', {
      method: 'POST',
      body: JSON.stringify({ buku_id: bukuId })
    });
    tampilkanToast('Ditambahkan ke keranjang.');
    perbaruiBadgeKeranjang();
  } catch(e) {
    tampilkanToast(e.message);
  }
}

async function hapusDariKeranjang(keranjangId, judul = 'buku ini') {
  const yakin = await konfirmasi({
    judul: 'Hapus dari Keranjang?',
    pesan: 'Kamu akan menghapus "' + judul + '" dari keranjang. Kamu bisa menambahkannya lagi kapan saja dari katalog.',
    teksYa: 'Ya, Hapus',
    bahaya: true,
  });
  if (!yakin) return;

  try {
    await apiFetch('api/keranjang.php?id=' + keranjangId, { method: 'DELETE' });
    tampilkanToast('Item dihapus.');
    if (typeof renderKeranjang === 'function') renderKeranjang();
    perbaruiBadgeKeranjang();
  } catch(e) {
    tampilkanToast(e.message);
  }
}

// ────────────────────────────────────────────────────────────
// MODAL KONFIRMASI (dipakai sebelum aksi penting: hapus item,
// batalkan pesanan, dll — supaya user tidak salah klik)
// ────────────────────────────────────────────────────────────
function konfirmasi(opsi) {
  const {
    judul       = 'Konfirmasi',
    pesan       = 'Apakah kamu yakin?',
    teksYa      = 'Ya, Lanjutkan',
    teksTidak   = 'Batal',
    bahaya      = true,   
  } = (typeof opsi === 'string') ? { pesan: opsi } : opsi;

  return new Promise((resolve) => {
    const lama = document.getElementById('pbKonfirmasiOverlay');
    if (lama) lama.remove();

    const warnaTombol = bahaya ? '#C92A2A' : '#15315C';

    const overlay = document.createElement('div');
    overlay.id = 'pbKonfirmasiOverlay';
    overlay.style.cssText = 'position:fixed;inset:0;background:rgba(21,49,92,.55);' +
      'backdrop-filter:blur(3px);z-index:1000;display:flex;align-items:center;' +
      'justify-content:center;padding:20px;opacity:0;transition:opacity .18s ease;';

    overlay.innerHTML =
      '<div id="pbKonfirmasiBox" style="background:#fff;border-radius:12px;max-width:380px;width:100%;' +
        'padding:26px 24px;box-shadow:0 20px 50px -12px rgba(21,49,92,.4);' +
        'transform:translateY(10px) scale(.97);transition:transform .18s ease;">' +
        '<h3 style="margin:0 0 8px;font-family:var(--font-display,\'Special Elite\',monospace);' +
          'font-size:1.1rem;color:#15315C;">' + judul + '</h3>' +
        '<p style="margin:0 0 22px;color:#515A6B;font-size:.88rem;line-height:1.55;">' + pesan + '</p>' +
        '<div style="display:flex;gap:10px;justify-content:flex-end;">' +
          '<button id="pbKonfirmasiTidak" style="padding:9px 16px;border-radius:8px;border:1.5px solid #D7DEE8;' +
            'background:#fff;color:#515A6B;font-family:\'IBM Plex Mono\',monospace;font-size:.8rem;cursor:pointer;">' +
            teksTidak + '</button>' +
          '<button id="pbKonfirmasiYa" style="padding:9px 16px;border-radius:8px;border:none;' +
            'background:' + warnaTombol + ';color:#fff;font-family:\'IBM Plex Mono\',monospace;font-size:.8rem;' +
            'cursor:pointer;font-weight:600;">' + teksYa + '</button>' +
        '</div>' +
      '</div>';

    document.body.appendChild(overlay);
    requestAnimationFrame(() => {
      overlay.style.opacity = '1';
      const box = document.getElementById('pbKonfirmasiBox');
      if (box) box.style.transform = 'translateY(0) scale(1)';
    });

    function tutup(hasil) {
      overlay.style.opacity = '0';
      setTimeout(() => overlay.remove(), 150);
      document.removeEventListener('keydown', onEsc);
      resolve(hasil);
    }
    function onEsc(e) { if (e.key === 'Escape') tutup(false); }

    document.getElementById('pbKonfirmasiYa').addEventListener('click', () => tutup(true));
    document.getElementById('pbKonfirmasiTidak').addEventListener('click', () => tutup(false));
    overlay.addEventListener('click', (e) => { if (e.target === overlay) tutup(false); });
    document.addEventListener('keydown', onEsc);
  });
}

// ────────────────────────────────────────────────────────────
// TOAST NOTIFIKASI
// ────────────────────────────────────────────────────────────
function tampilkanToast(teks) {
  var existing = document.getElementById('pbToast');
  if (existing) existing.remove();
  var toast = document.createElement('div');
  toast.id = 'pbToast';
  toast.textContent = teks;
  toast.style.cssText = 'position:fixed;bottom:24px;right:24px;background:#15315C;color:#FFFFFF;' +
    'padding:12px 18px;font-family:\'IBM Plex Mono\',monospace;font-size:.8rem;letter-spacing:.03em;' +
    'z-index:999;border:1.5px solid #F2A93B;';
  document.body.appendChild(toast);
  setTimeout(() => toast.remove(), 2200);
}

// ────────────────────────────────────────────────────────────
// NAVBAR
// ────────────────────────────────────────────────────────────
function perbaruiNavbar() {
  const user     = getUser();
  const navLogin = document.getElementById('navLogin');
  const navUser  = document.getElementById('navUser');
  const navJual  = document.getElementById('navJualLink');
  const navAdmin = document.getElementById('navAdminLink');
  const navCart  = document.getElementById('navCartWrap');

  if (!navLogin || !navUser) return;

  if (user) {
    navLogin.style.display = 'none';
    navUser.style.display  = 'inline-flex';
    // ✅ Keranjang cuma boleh dilihat user yang sudah login/daftar.
    if (navCart) navCart.style.display = 'flex';
    const nama = navUser.querySelector('#navNama');
    if (nama) nama.textContent = user.nama_lengkap.split(' ')[0];
    // Admin hanya untuk memantau — tidak bisa jual buku.
    if (navJual) navJual.style.display = (user.role === 'admin') ? 'none' : '';
    if (navAdmin) navAdmin.style.display = (user.role === 'admin') ? 'flex' : 'none';
  } else {
    navLogin.style.display = 'inline-flex';
    navUser.style.display  = 'none';
    // ✅ Pengunjung yang belum login TIDAK melihat ikon keranjang sama sekali.
    if (navCart) navCart.style.display = 'none';
    if (navJual) navJual.style.display = 'none';
    if (navAdmin) navAdmin.style.display = 'none';
  }
}

// ────────────────────────────────────────────────────────────
// LOGOUT
// ────────────────────────────────────────────────────────────
async function logout() {
  try {
    await apiFetch('api/auth.php?action=logout', { method: 'POST' });
  } catch(e) {
  }
  // Hentikan polling notifikasi & badge chat
  if (typeof _notifInterval !== 'undefined' && _notifInterval) {
    clearInterval(_notifInterval);
    _notifInterval = null;
  }
  if (typeof _chatBadgeInterval !== 'undefined' && _chatBadgeInterval) {
    clearInterval(_chatBadgeInterval);
    _chatBadgeInterval = null;
  }
  const navChatWrap = document.getElementById('navChatWrap');
  if (navChatWrap) navChatWrap.style.display = 'none';
  const navCartWrap = document.getElementById('navCartWrap');
  if (navCartWrap) navCartWrap.style.display = 'none';
  hapusToken();

  tampilkanToast('Berhasil keluar. Sampai jumpa!');
  setTimeout(() => window.location.href = 'login.php', 800);
}

// ────────────────────────────────────────────────────────────
// FORMAT RUPIAH
// ────────────────────────────────────────────────────────────
function formatRupiah(n) {
  return 'Rp' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

// ────────────────────────────────────────────────────────────
// SINKRON ULANG DATA USER (mis. role) DARI SERVER
// ────────────────────────────────────────────────────────────
// Data user (termasuk role) cuma tersimpan di localStorage/sessionStorage
// sejak saat login, dan tidak otomatis ikut berubah kalau ada perubahan
// di server (mis. akun dinaikkan jadi admin lewat Panel Admin). Fungsi ini
// menyegarkan cache tsb secara diam-diam tiap kali halaman dibuka, supaya
// perubahan role/data profil langsung kepakai tanpa perlu logout-login.
async function sinkronUlangUser() {
  if (!sudahLogin()) return;
  try {
    const profil = await apiFetch('api/profil.php');
    if (!profil || profil.error) return;
    const user = getUser();
    if (!user) return;
    const ingat = !!localStorage.getItem(PB_USER_KEY); // tau mau simpan ke localStorage atau sessionStorage
    setUser({ ...user, ...profil }, ingat);
    perbaruiNavbar();
    terapkanBatasanAdmin();
  } catch (e) { /* silent — gagal sinkron nggak boleh ganggu pemakaian */ }
}

// ────────────────────────────────────────────────────────────
// BATASAN AKUN ADMIN — admin cuma untuk memantau, bukan berbelanja
// ────────────────────────────────────────────────────────────
function terapkanBatasanAdmin() {
  const user = getUser();
  if (!user || user.role !== 'admin') return;

  // Sembunyikan semua tombol "+ Keranjang" di katalog, beranda, & detail buku
  document.querySelectorAll('[onclick^="tambahKeranjang"]').forEach(btn => {
    btn.style.display = 'none';
  });
  const btnBeli = document.getElementById('btnBeliSekarang');
  if (btnBeli) btnBeli.style.display = 'none';

  // Link "Keranjang" di dropdown navbar juga disembunyikan untuk admin.
  const navKeranjangLink = document.getElementById('navKeranjangLink');
  if (navKeranjangLink) navKeranjangLink.style.display = 'none';

  // Halaman jual/keranjang/checkout bukan untuk admin — alihkan ke Panel Admin
  const halamanTerlarang = ['jual.php', 'keranjang.php', 'checkout.php'];
  const halamanSkrg = location.pathname.split('/').pop();
  if (halamanTerlarang.includes(halamanSkrg)) {
    tampilkanToast('Akun admin hanya untuk memantau, tidak bisa berbelanja/menjual buku.');
    setTimeout(() => window.location.href = 'admin.php', 1200);
  }
}

// ────────────────────────────────────────────────────────────
// INIT
// ────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  perbaruiBadgeKeranjang();
  perbaruiNavbar();
  terapkanBatasanAdmin();
  sinkronUlangUser();
  // Kalau halaman ini punya kebutuhan realtime khusus (mis. chat.php
  // yang sedang membuka satu percakapan), dia akan sudah men-set
  // window.SSE_PESANAN_ID SEBELUM baris ini jalan (dieksekusi sinkron
  // saat script di-parse, sebelum DOMContentLoaded terpicu), lalu
  // memanggil ulang mulaiRealtimeEvents() sendiri dengan parameter
  // percakapan itu. Di sini cukup buka koneksi umum dulu.
  mulaiRealtimeEvents();
  initReveal();
  initNavbarScroll();
});

// ── SCROLL REVEAL ──────────────────────────────────────────
function initReveal() {
  const els = document.querySelectorAll('.reveal');
  if (!els.length) return;
  const io = new IntersectionObserver((entries) => {
    entries.forEach(e => {
      if (e.isIntersecting) { e.target.classList.add('visible'); io.unobserve(e.target); }
    });
  }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
  els.forEach(el => io.observe(el));
}

// ── NAVBAR SHADOW ON SCROLL ────────────────────────────────
function initNavbarScroll() {
  const nav = document.querySelector('.navbar');
  if (!nav) return;
  window.addEventListener('scroll', () => {
    nav.classList.toggle('scrolled', window.scrollY > 20);
  }, { passive: true });
}

// ════════════════════════════════════════════════════════════
// NOTIFIKASI PENJUAL
// ════════════════════════════════════════════════════════════

async function perbaruiBadgeNotif() {
  if (!sudahLogin()) return;
  const wrap = document.getElementById('navNotifWrap');
  if (wrap) wrap.style.display = 'inline-flex';
  try {
    const data  = await apiFetch('api/notifikasi.php?hanya_belum_dibaca=1');
    const count = data.belum_dibaca || 0;
    const badge = document.getElementById('navNotifCount');
    if (badge) { badge.textContent = count; badge.style.display = count > 0 ? 'block' : 'none'; }
  } catch(e) { /* silent */ }
}

async function toggleNotifPanel() {
  const panel = document.getElementById('notifPanel');
  if (!panel) return;
  const akanDibuka = !panel.classList.contains('is-open');
  panel.classList.toggle('is-open', akanDibuka);
  if (akanDibuka) await muatNotifikasi();
}

function tutupNotifPanel() {
  const p = document.getElementById('notifPanel');
  if (p) p.classList.remove('is-open');
}

async function muatNotifikasi() {
  const list = document.getElementById('notifList');
  if (!list) return;
  list.innerHTML = '<p style="color:#7C8696;font-size:.8rem;padding:16px;text-align:center;">Memuat...</p>';
  try {
    const data   = await apiFetch('api/notifikasi.php');
    const notifs = data.data || [];

    const badge = document.getElementById('navNotifCount');
    if (badge) badge.style.display = 'none';

    if (notifs.length === 0) {
      list.innerHTML = '<p style="color:#7C8696;font-size:.8rem;padding:16px;text-align:center;">Belum ada notifikasi.</p>';
      return;
    }

    const labelTipe = {
      pesanan_masuk      : '🛒 Pesanan',
      pesanan_dibatalkan : '❌ Dibatalkan',
      pesanan_selesai    : '✅ Selesai',
      pesan_baru         : '💬 Pesan Baru',
    };

    function bersihkanWA(no) {
      let n = (no || '').replace(/\D/g,'');
      return n.startsWith('0') ? '62' + n.slice(1) : n;
    }
    function formatTgl(str) {
      return new Date(str).toLocaleString('id-ID',{day:'2-digit',month:'short',hour:'2-digit',minute:'2-digit'});
    }

    list.innerHTML = notifs.map(n => {
      const waNo   = bersihkanWA(n.wa_pengirim);
      const kode   = n.kode_pesanan || '';
      const pesanWA = encodeURIComponent(
        'Halo ' + n.nama_pengirim + ', pesanan kamu *' + kode + '* untuk buku "' + n.judul_buku + '" sudah saya terima. Kapan kita bisa bertemu untuk serah terima?'
      );
      const waBtn = waNo
        ? '<a href="https://wa.me/' + waNo + '?text=' + pesanWA + '" target="_blank" rel="noopener" ' +
          'style="display:inline-flex;align-items:center;gap:5px;margin-top:7px;margin-right:6px;' +
          'padding:5px 10px;background:#25D366;color:#fff;border-radius:6px;' +
          'font-size:.7rem;font-family:\'IBM Plex Mono\',monospace;text-decoration:none;">' +
          '<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M20.5 3.5A12 12 0 003.5 20.5L2 22l1.5-5.5A12 12 0 1020.5 3.5z"/></svg>' +
          'WA ' + n.nama_pengirim + '</a>'
        : '';
      const chatBtn = (n.pesanan_id && n.kode_pesanan)
        ? '<a href="chat.php?id=' + n.pesanan_id + '" ' +
          'style="display:inline-flex;align-items:center;gap:5px;margin-top:7px;' +
          'padding:5px 10px;background:#15315C;color:#FFFFFF;border:1px solid #F2A93B;border-radius:6px;' +
          'font-size:.7rem;font-family:\'IBM Plex Mono\',monospace;text-decoration:none;">' +
          '<svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>' +
          'Buka Chat</a>'
        : '';

      return '<div class="notif-item" style="padding:12px 16px;border-bottom:1px solid #18305A;">' +
        '<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">' +
          '<span style="font-size:.7rem;font-family:\'IBM Plex Mono\',monospace;color:#F2A93B;">' +
            (labelTipe[n.tipe] || n.tipe) + '</span>' +
          '<span style="font-size:.68rem;color:#515A6B;white-space:nowrap;">' + formatTgl(n.dibuat_pada) + '</span>' +
        '</div>' +
        '<p style="margin:5px 0 0;color:#D2D9E5;font-size:.78rem;line-height:1.5;">' + n.pesan + '</p>' +
        '<div style="display:flex;flex-wrap:wrap;gap:0;">' + waBtn + chatBtn + '</div>' +
      '</div>';
    }).join('');

  } catch(e) {
    list.innerHTML = '<p style="color:#E8741A;font-size:.8rem;padding:16px;">' + e.message + '</p>';
  }
}

// ════════════════════════════════════════════════════════════
// REALTIME (SSE) — pengganti setInterval polling untuk notifikasi
// dan badge chat. Koneksi dibuka sekali lewat EventSource ke
// api/events.php dan ditahan terbuka; server yang push event begitu
// ada data baru, jadi UI update sendiri tanpa nembak ulang request
// tiap beberapa detik apalagi nunggu user refresh.
// ════════════════════════════════════════════════════════════
function updateNotifBadge(count) {
  const badge = document.getElementById('navNotifCount');
  if (badge) { badge.textContent = count; badge.style.display = count > 0 ? 'block' : 'none'; }
}
function updateChatBadge(totalUnread) {
  const badge = document.getElementById('navChatCount');
  if (badge) { badge.textContent = totalUnread; badge.style.display = totalUnread > 0 ? 'inline' : 'none'; }
}

let _sseConn      = null;
let _sseGetParams = () => '';
let _sseRetry     = null;

// getParamsFn (opsional): fungsi yang mengembalikan potongan query
// string tambahan, mis. '&pesanan_id=12&sejak=45' dari chat.php.
// Dipanggil ULANG setiap kali reconnect, supaya nilainya selalu segar
// (bukan nilai lama yang "beku" dari saat pertama connect).
function mulaiRealtimeEvents(getParamsFn) {
  if (!sudahLogin()) return;
  if (typeof getParamsFn === 'function') _sseGetParams = getParamsFn;

  const wrapNotif = document.getElementById('navNotifWrap');
  if (wrapNotif) wrapNotif.style.display = 'inline-flex';
  const wrapChat = document.getElementById('navChatWrap');
  if (wrapChat) wrapChat.style.display = 'inline-flex';

  _sseConnect();
}

function _sseConnect() {
  if (!sudahLogin()) return;
  if (_sseRetry) { clearTimeout(_sseRetry); _sseRetry = null; }
  if (_sseConn) { try { _sseConn.close(); } catch (e) {} }

  const token = getToken();
  const url   = 'api/events.php?token=' + encodeURIComponent(token) + _sseGetParams();
  const es    = new EventSource(url);
  _sseConn    = es;

  es.addEventListener('notif', (e) => {
    try { updateNotifBadge(JSON.parse(e.data).belum_dibaca || 0); } catch (err) {}
  });

  es.addEventListener('chatlist', (e) => {
    try {
      const list = JSON.parse(e.data).data || [];
      updateChatBadge(list.reduce((jumlah, c) => jumlah + (c.belum_dibaca || 0), 0));
      if (typeof window.onChatListRealtime === 'function') window.onChatListRealtime(list);
    } catch (err) {}
  });

  es.addEventListener('message', (e) => {
    try {
      if (typeof window.onNewChatMessage === 'function') window.onNewChatMessage(JSON.parse(e.data));
    } catch (err) {}
  });

  es.addEventListener('auth_error', () => {
    try { es.close(); } catch (err) {}
  });

  // Server menutup koneksi dengan rapi tiap ~50 detik (batas aman
  // shared hosting) lalu kirim event 'bye' — langsung sambung ulang
  // tanpa delay panjang, beda dari reconnect karena error asli.
  es.addEventListener('bye', () => {
    try { es.close(); } catch (err) {}
    _sseRetry = setTimeout(_sseConnect, 200);
  });

  es.onerror = () => {
    try { es.close(); } catch (err) {}
    _sseRetry = setTimeout(_sseConnect, 3000);
  };
}


/* ============== TOGGLE LIHAT PASSWORD ============== */
function togglePassword(inputId, btn) {
  const input = document.getElementById(inputId);
  if (!input) return;
  const isHidden = input.type === 'password';
  input.type = isHidden ? 'text' : 'password';
  btn.classList.toggle('is-visible', isHidden);
  btn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');

  const eyeOpen  = btn.querySelector('.icon-eye-open');
  const eyeClose = btn.querySelector('.icon-eye-closed');
  if (eyeOpen && eyeClose) {
    eyeOpen.style.display  = isHidden ? 'none' : 'block';
    eyeClose.style.display = isHidden ? 'block' : 'none';
  }
}
