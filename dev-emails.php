<?php
// dev-emails.php — Viewer email mode dev (HANYA jalan di localhost).
// Hapus atau blokir file ini sebelum deploy ke server publik.

$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1']);
if (!$isLocal) {
    http_response_code(403);
    die('Halaman ini hanya bisa diakses dari localhost.');
}

$dir   = __DIR__ . '/storage/dev-emails';
$files = is_dir($dir) ? array_diff(scandir($dir), ['.', '..']) : [];
rsort($files); // terbaru duluan

$pilih = $_GET['file'] ?? null;
$isi   = null;
if ($pilih && in_array($pilih, $files, true)) {
    $isi = file_get_contents($dir . '/' . $pilih);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Dev Email Viewer — YamaShelf</title>
<style>
  body { font-family: 'IBM Plex Mono', monospace; background:#0F1B2E; color:#D2D9E5; margin:0; display:flex; height:100vh; }
  aside { width:320px; background:#15315C; overflow-y:auto; border-right:1px solid #24406e; }
  aside h2 { font-size:.85rem; color:#F2A93B; padding:14px 16px; margin:0; border-bottom:1px solid #24406e; }
  aside a { display:block; padding:10px 16px; font-size:.72rem; color:#D2D9E5; text-decoration:none; border-bottom:1px solid #1c3355; }
  aside a:hover, aside a.active { background:#1c3355; }
  main { flex:1; padding:24px 32px; overflow-y:auto; }
  pre { white-space:pre-wrap; word-break:break-word; background:#0F1B2E; padding:20px; border:1px solid #24406e; border-radius:8px; font-size:.85rem; line-height:1.6; }
  .empty { color:#7C8696; padding:20px; }
  a.link { color:#F2A93B; }
</style>
</head>
<body>
  <aside>
    <h2>📬 Email Tersimpan (Mode Dev)</h2>
    <?php if (empty($files)): ?>
      <p class="empty">Belum ada email. Coba trigger "Lupa Kata Sandi" dulu.</p>
    <?php else: foreach ($files as $f): ?>
      <a href="?file=<?= urlencode($f) ?>" class="<?= $f === $pilih ? 'active' : '' ?>"><?= htmlspecialchars($f) ?></a>
    <?php endforeach; endif; ?>
  </aside>
  <main>
    <?php if ($isi): ?>
      <pre><?= htmlspecialchars($isi) ?></pre>
    <?php else: ?>
      <p class="empty">Pilih salah satu email di sebelah kiri untuk lihat isinya.<br><br>
      Catatan: halaman ini cuma untuk development lokal. Kalau nanti sudah isi SMTP_HOST
      di <code>includes/mail_config.php</code>, email akan benar-benar terkirim dan folder
      ini tidak lagi terpakai.</p>
    <?php endif; ?>
  </main>
</body>
</html>
