<?php
$base_url    = '.';
$page_title  = 'Daftar Akun';
$current_page = 'register';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<div class="auth-wrap">
  <div class="auth-card" data-anim="" style="max-width:460px;">
    <div class="brand">
      <img src="assets/img/logo-uym.png" alt="Logo UYM" class="brand-logo-img">
      <span>YamaShelf</span>
    </div>
    <h2>Buat Akun Mahasiswa</h2>
    <p class="sub">Khusus untuk mahasiswa Universitas Yatsi Madani dan komunitas kampus mitra.</p>

    <div id="errorMsg" style="display:none;color:#C92A2A;font-size:.85rem;margin-bottom:12px;padding:10px 14px;border:1px solid #C92A2A;border-radius:6px;"></div>
    <div id="successMsg" style="display:none;color:#15315C;font-size:.85rem;margin-bottom:12px;padding:10px 14px;border:1px solid #15315C;border-radius:6px;"></div>

    <form id="formRegister" onsubmit="handleRegister(event)">
      <div class="field">
        <label for="nama">Nama Lengkap</label>
        <input type="text" id="nama" placeholder="Nama sesuai KTM" required>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="prodi">Program Studi</label>
          <select id="prodi" required>
            <option value="">Pilih prodi</option>
            <option>Bisnis Digital</option>
            <option>Ilmu Komputer</option>
            <option>Ilmu Keperawatan</option>
            <option>Gizi</option>
            <option>Kewirausahaan</option>
            <option>Kebidanan</option>
            <option>Ners</option>
          </select>
        </div>
        <div class="field">
          <label for="angkatan">Angkatan</label>
          <input type="text" id="angkatan" placeholder="Mis. 2023" maxlength="4" required>
        </div>
      </div>
      <div class="field">
        <label for="email">Email Kampus</label>
        <input type="email" id="email" placeholder="nama@uym.ac.id" pattern=".+@uym\.ac\.id$" title="Gunakan email kampus @uym.ac.id" required>
        <small style="color:#7C8696;display:block;margin-top:6px;">Wajib pakai email kampus (@uym.ac.id).</small>
      </div>
      <div class="field">
        <label for="wa">Nomor WhatsApp</label>
        <input type="text" id="wa" placeholder="08xx-xxxx-xxxx" required>
      </div>
      <div class="field">
        <label for="password">Kata Sandi</label>
        <div class="password-wrap" style="position:relative;">
          <input type="password" id="password" placeholder="Minimal 8 karakter" minlength="8" required style="padding-right:42px;">
          <button type="button" class="toggle-password" onclick="togglePassword('password', this)" aria-label="Lihat kata sandi" style="position:absolute;top:0;right:0;width:42px;height:100%;display:flex;align-items:center;justify-content:center;background:none;border:none;cursor:pointer;color:#515A6B;padding:0;">
            <svg class="icon-eye-open" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:block;"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="icon-eye-closed" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M17.94 17.94A10.94 10.94 0 0112 20c-7 0-11-8-11-8a20.3 20.3 0 015.06-5.94M9.9 4.24A10.4 10.4 0 0112 4c7 0 11 8 11 8a20.3 20.3 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/><path d="M1 1l22 22"/></svg>
          </button>
        </div>
      </div>
      <div class="checkbox-row">
        <input type="checkbox" id="setuju" required>
        <label for="setuju" style="margin:0;">Saya menyetujui ketentuan jual-beli antar mahasiswa</label>
      </div>
      <button type="submit" id="btnDaftar" class="btn btn-primary btn-block">Daftar Sekarang</button>
    </form>

    <p class="auth-foot">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script>
async function handleRegister(e) {
  e.preventDefault();
  const btn    = document.getElementById('btnDaftar');
  const errEl  = document.getElementById('errorMsg');
  const sukEl  = document.getElementById('successMsg');

  errEl.style.display = 'none';
  sukEl.style.display = 'none';

  const emailVal = document.getElementById('email').value.trim();
  if (!/@uym\.ac\.id$/i.test(emailVal)) {
    errEl.textContent = 'Pendaftaran hanya untuk email kampus (@uym.ac.id).';
    errEl.style.display = 'block';
    return;
  }

  btn.disabled = true;
  btn.textContent = 'Mendaftarkan...';

  const payload = {
    nama_lengkap : document.getElementById('nama').value.trim(),
    prodi        : document.getElementById('prodi').value,
    angkatan     : document.getElementById('angkatan').value,
    email        : emailVal,
    no_whatsapp  : document.getElementById('wa').value.trim(),
    password     : document.getElementById('password').value,
  };

  try {
    await apiFetch('api/auth.php?action=register', {
      method: 'POST',
      body: JSON.stringify(payload)
    });

    sukEl.textContent = 'Akun berhasil dibuat! Mengalihkan ke halaman login...';
    sukEl.style.display = 'block';
    setTimeout(() => window.location.href = 'login.php', 1800);

  } catch(err) {
    errEl.textContent = err.message;
    errEl.style.display = 'block';
    btn.disabled = false;
    btn.textContent = 'Daftar Sekarang';
  }
}
</script>
