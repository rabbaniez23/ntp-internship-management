<?php
/** Layout minimal untuk pengunjung yang belum login (halaman error). @var string $content @var string $title */
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'NTP Internship') ?> — NTP Internship</title>
  <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body>
  <header class="pub-header scrolled" data-solid="1">
    <div class="wrap">
      <a class="brand" href="/"><span class="logo-chip"><img src="/assets/img/logo-ntp.webp" alt="PT Nusantara Turbin dan Propulsi" width="230" height="34"></span><span class="brand-sub">Internship<br>Program</span></a>
      <nav class="pub-nav" aria-label="Navigasi publik"><a class="btn btn-outline-light" href="/login">Masuk</a><a class="btn btn-accent" href="/register">Daftar</a></nav>
    </div>
  </header>
  <main style="padding:120px 16px 48px"><?= $content ?></main>
  <script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
