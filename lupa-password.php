<?php
$base_url     = '.';
$page_title   = 'Lupa Kata Sandi';
$current_page = '';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<div class="auth-wrap">
  <div class="auth-card" data-anim="">

    <div class="brand">
      <img src="assets/img/logo-uym.png" alt="Logo UYM" class="brand-logo-img">
      <span>YamaShelf</span>
    </div>

    <!-- Step 1: input email -->
    <div id="stepEmail">
      <h2>Lupa Kata Sandi?</h2>
      <p class="sub">Masukkan email kampusmu. Kami akan kirimkan link untuk membuat kata sandi baru.</p>

      <div id="errEmail" style="display:none;color:#C92A2A;font-size:.85rem;margin-bottom:12px;
           padding:10px 14px;border:1px solid #C92A2A;border-radius:6px;"></div>

      <form id="formEmail" onsubmit="kirimEmail(event)">
        <div class="field">
          <label for="email">Email Kampus</label>
          <input type="email" id="email" placeholder="nama@uym.ac.id" required autocomplete="email">
        </div>
        <button type="submit" id="btnKirim" class="btn btn-dark btn-block">
          Kirim Link Reset
        </button>
      </form>
    </div>

    <!-- Step 2: konfirmasi terkirim -->
    <div id="stepSukses" style="display:none;text-align:center;">
      <div style="font-size:3rem;margin-bottom:16px;">📬</div>
      <h2>Cek Emailmu!</h2>
      <p class="sub" style="margin-bottom:0;">
        Link reset kata sandi sudah dikirim ke <strong id="emailTarget"></strong>.<br>
        Link berlaku selama <strong>1 jam</strong>. Cek juga folder Spam jika tidak masuk Inbox.
      </p>
      <p style="margin-top:24px;">
        <a href="login.php" style="color:var(--stamp-red);font-weight:600;font-size:.9rem;">
          ← Kembali ke halaman masuk
        </a>
      </p>
    </div>

    <p class="auth-foot" id="footerLink">
      Ingat kata sandi? <a href="login.php">Masuk di sini</a>
    </p>

  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script>
async function kirimEmail(e) {
  e.preventDefault();
  const email  = document.getElementById('email').value.trim();
  const btn    = document.getElementById('btnKirim');
  const errEl  = document.getElementById('errEmail');

  btn.disabled    = true;
  btn.textContent = 'Mengirim...';
  errEl.style.display = 'none';

  try {
    const res  = await fetch('api/auth.php?action=lupa_password', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email })
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Gagal mengirim.');

    // Tampil step sukses
    document.getElementById('emailTarget').textContent = email;
    document.getElementById('stepEmail').style.display  = 'none';
    document.getElementById('stepSukses').style.display = 'block';
    document.getElementById('footerLink').style.display = 'none';

  } catch(err) {
    errEl.textContent   = err.message;
    errEl.style.display = 'block';
    btn.disabled        = false;
    btn.textContent     = 'Kirim Link Reset';
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (sudahLogin()) window.location.href = 'index.php';
});
</script>
