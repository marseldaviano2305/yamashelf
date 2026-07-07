<?php
$base_url     = '.';
$page_title   = 'Masuk';
$current_page = 'login';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<div class="auth-wrap">
  <div class="auth-card" data-anim="">
    <div class="brand">
      <img src="assets/img/logo-uym.png" alt="Logo UYM" class="brand-logo-img">
      <span>YamaShelf</span>
    </div>
    <h2>Masuk ke Akunmu</h2>
    <p class="sub">Gunakan email kampus untuk mengakses katalog dan keranjangmu.</p>

    <div id="errorMsg" style="display:none;color:#C92A2A;font-size:.85rem;margin-bottom:12px;padding:10px 14px;border:1px solid #C92A2A;border-radius:6px;"></div>

    <form id="formLogin" onsubmit="handleLogin(event)">
      <div class="field">
        <label for="email">Email Kampus</label>
        <input type="email" id="email" placeholder="nama@uym.ac.id" required autocomplete="username">
      </div>
      <div class="field">
        <label for="password">Kata Sandi</label>
        <div class="password-wrap" style="position:relative;">
          <input type="password" id="password" required autocomplete="current-password" style="padding-right:42px;">
          <button type="button" class="toggle-password" onclick="togglePassword('password', this)" aria-label="Lihat kata sandi" style="position:absolute;top:0;right:0;width:42px;height:100%;display:flex;align-items:center;justify-content:center;background:none;border:none;cursor:pointer;color:#515A6B;padding:0;">
            <svg class="icon-eye-open" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:block;"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="icon-eye-closed" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M17.94 17.94A10.94 10.94 0 0112 20c-7 0-11-8-11-8a20.3 20.3 0 015.06-5.94M9.9 4.24A10.4 10.4 0 0112 4c7 0 11 8 11 8a20.3 20.3 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/><path d="M1 1l22 22"/></svg>
          </button>
        </div>
      </div>
      <div class="checkbox-row" style="justify-content:space-between;">
        <div style="display:flex;align-items:center;gap:8px;">
          <input type="checkbox" id="remember">
          <label for="remember" style="margin:0;">Ingat saya di perangkat ini</label>
        </div>
        <a href="lupa-password.php" style="font-size:.82rem;color:var(--stamp-red);font-weight:600;">Lupa kata sandi?</a>
      </div>
      <button type="submit" id="btnLogin" class="btn btn-primary btn-block">Masuk</button>
    </form>

    <p class="auth-foot">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script>
async function handleLogin(e) {
  e.preventDefault();
  const btn   = document.getElementById('btnLogin');
  const errEl = document.getElementById('errorMsg');
  const ingat = document.getElementById('remember').checked;
  const email    = document.getElementById('email').value.trim();
  const password = document.getElementById('password').value;

  btn.disabled    = true;
  btn.textContent = 'Memproses...';
  errEl.style.display = 'none';
  hapusToken();

  try {
    const res = await fetch('api/auth.php?action=login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, password })
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Login gagal.');

    setToken(data.token, ingat);
    setUser(data.mahasiswa, ingat);

    tampilkanToast('Selamat datang, ' + data.mahasiswa.nama_lengkap.split(' ')[0] + '!');
    setTimeout(() => window.location.href = 'index.php', 800);

  } catch(err) {
    errEl.textContent   = err.message;
    errEl.style.display = 'block';
    btn.disabled        = false;
    btn.textContent     = 'Masuk';
  }
}

// Redirect jika sudah login
document.addEventListener('DOMContentLoaded', () => {
  if (sudahLogin()) window.location.href = 'index.php';
});
</script>
