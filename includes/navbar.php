<?php ?>
<style>
/* ════════════════════════════════════════════════════════════
   DROPDOWN NOTIFIKASI — murni CSS (bukan GSAP/inline-style JS)
   Sengaja TIDAK dianimasikan lewat JS/GSAP: dropdown seperti ini
   gampang banget "nyangkut" kalau tombolnya diklik cepat/berkali-
   kali, karena tween JS butuh waktu untuk selesai dan bisa saling
   menimpa. Transisi CSS ditangani langsung oleh browser, jadi mau
   diklik secepat apapun statenya selalu konsisten (browser otomatis
   membalik arah transisi kapan saja tanpa pernah nyangkut di tengah).
   ════════════════════════════════════════════════════════════ */
.notif-wrap { position: relative; display: none; }
.notif-bell-btn {
  background: none; border: 1.5px solid #15315C; border-radius: 8px;
  padding: 6px 10px; cursor: pointer; display: flex; align-items: center;
  color: #15315C; position: relative;
}
.notif-bell-badge {
  display: none; background: #C92A2A; color: #fff; border-radius: 999px;
  font-size: .65rem; font-family: 'IBM Plex Mono', monospace;
  padding: 1px 5px; min-width: 16px; text-align: center; line-height: 1.4;
  position: absolute; top: -5px; right: -5px;
}
.notif-dropdown {
  position: absolute; right: 0; top: calc(100% + 8px);
  width: 320px; max-width: calc(100vw - 24px);
  background: #0F2747; border: 1.5px solid #28447A; border-radius: 10px;
  z-index: 300; overflow: hidden; box-shadow: 0 8px 32px rgba(0,0,0,.45);
  opacity: 0; visibility: hidden; pointer-events: none;
  transform: translateY(-10px) scale(.96);
  transform-origin: top right;
  transition: opacity .18s ease, transform .18s ease, visibility 0s linear .18s;
}
.notif-dropdown.is-open {
  opacity: 1; visibility: visible; pointer-events: auto;
  transform: translateY(0) scale(1);
  transition: opacity .18s ease, transform .18s ease, visibility 0s linear 0s;
}
.notif-dropdown-head {
  padding: 12px 16px; border-bottom: 1px solid #28447A;
  display: flex; justify-content: space-between; align-items: center;
}
.notif-dropdown-head span {
  color: #FFFFFF; font-family: 'IBM Plex Mono', monospace;
  font-size: .8rem; letter-spacing: .04em;
}
.notif-dropdown-close { background: none; border: none; color: #7C8696; cursor: pointer; font-size: 1rem; line-height: 1; }
.notif-dropdown-list { max-height: 380px; overflow-y: auto; padding: 8px 0; }

@media (max-width: 640px) {
  .notif-dropdown { position: fixed; left: 12px; right: 12px; top: 64px; width: auto; max-width: none; }
}
</style>

<header class="navbar">
  <div class="container navbar-inner">

    <a class="brand" href="<?= $base_url ?>/index.php">
      <img src="<?= $base_url ?>/assets/img/logo-uym.png" alt="Logo UYM" class="brand-logo-img">
      <span>
        Yama<strong>Shelf</strong>
        <small>Buku Kampus</small>
      </span>
    </a>

    <nav class="nav-links" id="navLinks">
      <a href="<?= $base_url ?>/katalog.php"  class="<?= $current_page==='katalog'  ? 'active' : '' ?>">Katalog</a>
      <a href="<?= $base_url ?>/jual.php"     class="<?= $current_page==='jual'     ? 'active' : '' ?>" id="navJualLink" style="display:none;">Jual Buku</a>
      <a href="<?= $base_url ?>/tentang.php"  class="<?= $current_page==='tentang'  ? 'active' : '' ?>">Tentang</a>
      <a href="<?= $base_url ?>/kontak.php"   class="<?= $current_page==='kontak'   ? 'active' : '' ?>">Kontak</a>
      <a href="<?= $base_url ?>/login.php" class="nav-mobile-login">Masuk</a>
    </nav>

    <div class="nav-actions">

      <!-- ✅ IKON KERANJANG — cuma tampil untuk user yang sudah login (di-toggle via JS di main.js) -->
      <a href="<?= $base_url ?>/keranjang.php" id="navCartWrap"
         class="cart-pill <?= $current_page==='keranjang' ? 'active' : '' ?>" style="display:none;">
        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
          <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/>
          <line x1="3" y1="6" x2="21" y2="6"/>
          <path d="M16 10a4 4 0 01-8 0"/>
        </svg>
        <span id="navCartCount" class="count">0</span>
      </a>
      <!-- ✅ END IKON KERANJANG -->

      <!-- ✅ IKON CHAT / PESAN -->
      <a href="<?= $base_url ?>/chat.php" id="navChatWrap"
         class="cart-pill <?= $current_page==='chat' ? 'active' : '' ?>"
         style="display:none;position:relative;" title="Pesan">
        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
          <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
        </svg>
        <span id="navChatCount" class="count" style="display:none;">0</span>
      </a>
      <!-- ✅ END IKON CHAT -->

      <!-- ✅ BELL NOTIFIKASI PENJUAL -->
      <div id="navNotifWrap" class="notif-wrap">
        <button id="navNotifBtn" onclick="toggleNotifPanel()" title="Notifikasi Pesanan" class="notif-bell-btn">
          <svg width="18" height="18" fill="none" stroke="#15315C" stroke-width="1.8" viewBox="0 0 24 24">
            <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.73 21a2 2 0 01-3.46 0"/>
          </svg>
          <span id="navNotifCount" class="notif-bell-badge">0</span>
        </button>

        <!-- Dropdown panel notifikasi (buka/tutup murni lewat class .is-open + CSS transition) -->
        <div id="notifPanel" class="notif-dropdown">
          <div class="notif-dropdown-head">
            <span>NOTIFIKASI PESANAN</span>
            <button onclick="tutupNotifPanel()" class="notif-dropdown-close">✕</button>
          </div>
          <div id="notifList" class="notif-dropdown-list">
            <p style="color:#7C8696;font-size:.8rem;padding:16px;text-align:center;">Memuat...</p>
          </div>
        </div>
      </div>
      <!-- ✅ END NOTIFIKASI -->

      <a id="navLogin" href="<?= $base_url ?>/login.php"
         class="btn btn-dark btn-sm <?= $current_page==='login' ? 'active' : '' ?>">
        Masuk
      </a>

      <div id="navUser" style="display:none;position:relative;">
        <button class="btn btn-dark btn-sm" onclick="toggleUserMenu()" style="gap:6px;">
          <svg width="14" height="14" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
          <span id="navNama">Kamu</span>
          <svg width="10" height="10" viewBox="0 0 10 10" fill="currentColor"><path d="M1 3l4 4 4-4"/></svg>
        </button>
        <div id="userMenu" style="display:none;position:absolute;right:0;top:calc(100% + 6px);
             background:#15315C;border:1px solid #28447A;border-radius:8px;
             min-width:160px;z-index:200;overflow:hidden;">
          <a href="<?= $base_url ?>/admin.php" id="navAdminLink" style="display:none;align-items:center;gap:8px;padding:10px 16px;color:#F2A93B;font-size:.85rem;text-decoration:none;border-bottom:1px solid #28447A;"
             onmouseover="this.style.background='#1D3B68'" onmouseout="this.style.background=''">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"/></svg>
            Panel Admin
          </a>
          <a href="<?= $base_url ?>/keranjang.php" id="navKeranjangLink"
             style="display:flex;align-items:center;gap:8px;padding:10px 16px;color:#FFFFFF;font-size:.85rem;text-decoration:none;"
             onmouseover="this.style.background='#1D3B68'" onmouseout="this.style.background=''">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/></svg>
            Keranjang
          </a>
          <a href="#" onclick="logout(); return false;"
             style="display:flex;align-items:center;gap:8px;padding:10px 16px;color:#FFFFFF;font-size:.85rem;text-decoration:none;border-top:1px solid #28447A;"
             onmouseover="this.style.background='#1D3B68'" onmouseout="this.style.background=''">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Keluar
          </a>
        </div>
      </div>

      <button class="nav-toggle" id="navToggle" onclick="toggleMobileNav()" aria-label="Menu">
        <svg id="iconHam" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <line x1="3" y1="6" x2="21" y2="6"/>
          <line x1="3" y1="12" x2="21" y2="12"/>
          <line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
        <svg id="iconClose" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="display:none;">
          <line x1="4" y1="4" x2="20" y2="20"/>
          <line x1="20" y1="4" x2="4" y2="20"/>
        </svg>
      </button>

    </div>
  </div>
</header>

<script>
// ── Tampilkan/sembunyikan elemen navbar sesuai status login ──
(function syncNavAuth() {
  const token = localStorage.getItem('pb_token') || sessionStorage.getItem('pb_token') || '';
  const jualLink = document.getElementById('navJualLink');

  if (token && jualLink) {
    // Admin hanya untuk memantau — link "Jual Buku" tetap disembunyikan.
    let role = null;
    try {
      const rawUser = localStorage.getItem('pb_user') || sessionStorage.getItem('pb_user');
      role = rawUser ? (JSON.parse(rawUser).role || null) : null;
    } catch (e) { role = null; }
    jualLink.style.display = (role === 'admin') ? 'none' : '';
  }
})();

function toggleUserMenu() {
  var m = document.getElementById('userMenu');
  m.style.display = m.style.display === 'none' ? 'block' : 'none';
}
document.addEventListener('click', function(e) {
  var nav = document.getElementById('navUser');
  if (nav && !nav.contains(e.target)) {
    var m = document.getElementById('userMenu');
    if (m) m.style.display = 'none';
  }
  // Tutup notif panel jika klik di luar — cukup lepas class .is-open,
  // CSS transition yang urus animasinya, jadi aman diklik berkali-kali.
  var notifWrap = document.getElementById('navNotifWrap');
  if (notifWrap && !notifWrap.contains(e.target)) {
    var p = document.getElementById('notifPanel');
    if (p) p.classList.remove('is-open');
  }
});
function toggleMobileNav() {
  var links = document.getElementById('navLinks');
  var ham   = document.getElementById('iconHam');
  var close = document.getElementById('iconClose');
  links.classList.toggle('open');
  var isOpen = links.classList.contains('open');
  ham.style.display   = isOpen ? 'none' : '';
  close.style.display = isOpen ? ''     : 'none';
}
</script>
