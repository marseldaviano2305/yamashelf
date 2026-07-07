<?php
$base_url     = '.';
$page_title   = 'Reset Kata Sandi';
$current_page = '';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';

$token = trim($_GET['token'] ?? '');
?>

<div class="auth-wrap">
  <div class="auth-card" data-anim="">

    <div class="brand">
      <img src="assets/img/logo-uym.png" alt="Logo UYM" class="brand-logo-img">
      <span>YamaShelf</span>
    </div>

    <?php if (!$token): ?>
      <!-- Token tidak ada di URL -->
      <h2 style="text-align:center;">Link Tidak Valid</h2>
      <p class="sub">Link reset yang kamu gunakan tidak valid. Silakan minta ulang.</p>
      <a href="lupa-password.php" class="btn btn-dark btn-block" style="margin-top:8px;">
        Minta Link Baru
      </a>

    <?php else: ?>
      <!-- Form ganti password -->
      <div id="stepForm">
        <h2>Buat Kata Sandi Baru</h2>
        <p class="sub">Masukkan kata sandi baru untuk akunmu. Minimal 8 karakter.</p>

        <div id="errReset" style="display:none;color:#C92A2A;font-size:.85rem;margin-bottom:12px;
             padding:10px 14px;border:1px solid #C92A2A;border-radius:6px;"></div>

        <form id="formReset" onsubmit="resetPassword(event)">
          <div class="field">
            <label for="pass1">Kata Sandi Baru</label>
            <div class="password-wrap" style="position:relative;">
              <input type="password" id="pass1" placeholder="Minimal 8 karakter" required minlength="8" autocomplete="new-password" style="padding-right:42px;">
              <button type="button" class="toggle-password" onclick="togglePassword('pass1', this)" aria-label="Lihat kata sandi" style="position:absolute;top:0;right:0;width:42px;height:100%;display:flex;align-items:center;justify-content:center;background:none;border:none;cursor:pointer;color:#515A6B;padding:0;">
                <svg class="icon-eye-open" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:block;"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="icon-eye-closed" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M17.94 17.94A10.94 10.94 0 0112 20c-7 0-11-8-11-8a20.3 20.3 0 015.06-5.94M9.9 4.24A10.4 10.4 0 0112 4c7 0 11 8 11 8a20.3 20.3 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/><path d="M1 1l22 22"/></svg>
              </button>
            </div>
          </div>
          <div class="field">
            <label for="pass2">Konfirmasi Kata Sandi</label>
            <div class="password-wrap" style="position:relative;">
              <input type="password" id="pass2" placeholder="Ulangi kata sandi" required minlength="8" autocomplete="new-password" style="padding-right:42px;">
              <button type="button" class="toggle-password" onclick="togglePassword('pass2', this)" aria-label="Lihat kata sandi" style="position:absolute;top:0;right:0;width:42px;height:100%;display:flex;align-items:center;justify-content:center;background:none;border:none;cursor:pointer;color:#515A6B;padding:0;">
                <svg class="icon-eye-open" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:block;"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="icon-eye-closed" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M17.94 17.94A10.94 10.94 0 0112 20c-7 0-11-8-11-8a20.3 20.3 0 015.06-5.94M9.9 4.24A10.4 10.4 0 0112 4c7 0 11 8 11 8a20.3 20.3 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/><path d="M1 1l22 22"/></svg>
              </button>
            </div>
          </div>

          <!-- Indikator kekuatan password -->
          <div style="margin-bottom:18px;">
            <div style="height:5px;background:#E3E9F2;border-radius:3px;overflow:hidden;">
              <div id="kekuatanBar" style="height:100%;width:0;transition:width .3s,background .3s;border-radius:3px;"></div>
            </div>
            <p id="kekuatanLabel" style="font-size:.72rem;color:#7C8696;margin:5px 0 0;font-family:'IBM Plex Mono',monospace;"></p>
          </div>

          <button type="submit" id="btnReset" class="btn btn-dark btn-block">
            Simpan Kata Sandi Baru
          </button>
        </form>
      </div>

      <!-- Step sukses -->
      <div id="stepSukses" style="display:none;text-align:center;">
        <div style="font-size:3rem;margin-bottom:16px;">✅</div>
        <h2>Kata Sandi Diperbarui!</h2>
        <p class="sub">Kata sandi barumu sudah aktif. Silakan masuk dengan kata sandi baru.</p>
        <a href="login.php" class="btn btn-dark btn-block" style="margin-top:16px;">
          Masuk Sekarang
        </a>
      </div>

    <?php endif; ?>

  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php if ($token): ?>
<script>
const TOKEN = <?= json_encode($token) ?>;

// Indikator kekuatan password
document.getElementById('pass1').addEventListener('input', function() {
  const v   = this.value;
  const bar = document.getElementById('kekuatanBar');
  const lbl = document.getElementById('kekuatanLabel');
  let skor  = 0;
  if (v.length >= 8)               skor++;
  if (/[A-Z]/.test(v))             skor++;
  if (/[0-9]/.test(v))             skor++;
  if (/[^A-Za-z0-9]/.test(v))      skor++;

  const map = {
    0: { w:'0%',   bg:'#E3E9F2', txt:'' },
    1: { w:'25%',  bg:'#C92A2A', txt:'Lemah' },
    2: { w:'50%',  bg:'#F2A93B', txt:'Cukup' },
    3: { w:'75%',  bg:'#2D9CDB', txt:'Kuat' },
    4: { w:'100%', bg:'#27AE60', txt:'Sangat Kuat' },
  };
  const s = map[skor];
  bar.style.width      = s.w;
  bar.style.background = s.bg;
  lbl.textContent      = s.txt;
});

async function resetPassword(e) {
  e.preventDefault();
  const pass1 = document.getElementById('pass1').value;
  const pass2 = document.getElementById('pass2').value;
  const btn   = document.getElementById('btnReset');
  const errEl = document.getElementById('errReset');

  errEl.style.display = 'none';

  if (pass1 !== pass2) {
    errEl.textContent   = 'Konfirmasi kata sandi tidak cocok.';
    errEl.style.display = 'block';
    return;
  }

  btn.disabled    = true;
  btn.textContent = 'Menyimpan...';

  try {
    const res  = await fetch('api/auth.php?action=reset_password', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ token: TOKEN, password_baru: pass1 })
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Gagal mereset kata sandi.');

    document.getElementById('stepForm').style.display   = 'none';
    document.getElementById('stepSukses').style.display = 'block';

  } catch(err) {
    errEl.textContent   = err.message;
    errEl.style.display = 'block';
    btn.disabled        = false;
    btn.textContent     = 'Simpan Kata Sandi Baru';
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (sudahLogin()) window.location.href = 'index.php';
});
</script>
<?php endif; ?>
