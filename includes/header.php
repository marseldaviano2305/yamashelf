<?php
if (!isset($page_title)) { $page_title = 'YamaShelf'; }
if (!isset($base_url)) { $base_url = '.'; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?> — YamaShelf</title>
<meta name="description" content="YamaShelf — platform jual beli buku bekas antar mahasiswa Universitas Yatsi Madani.">
<!-- Preload hero image so it renders immediately -->
<link rel="preload" as="image" href="<?= $base_url ?>/assets/img/perpus-modern.jpg">
<link rel="preload" as="image" href="<?= $base_url ?>/assets/img/gedung-kampus.jpg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Special+Elite&family=Lora:ital,wght@0,400;0,500;0,600;1,400&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $base_url ?>/assets/css/style.css?v=2">
<link rel="stylesheet" href="<?= $base_url ?>/assets/css/animations.css">
<!-- GSAP + ScrollTrigger -->
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
</head>
<body>
