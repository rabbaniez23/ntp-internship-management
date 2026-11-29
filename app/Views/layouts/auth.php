<?php
/**
 * Layout halaman masuk/daftar/lupa password: panel foto di kiri, form di kanan.
 * @var string $content
 * @var string $title
 * @var string $eyebrow
 * @var string $quote   HTML terpercaya (dari view)
 */

use App\Support\Flash;
use App\Support\View;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Masuk') ?> — NTP Internship</title>
  <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body>
  <div class="auth">
    <aside class="auth-side">
      <div class="photo"><img src="/assets/img/ntp-aero.webp" alt=""></div>
      <a class="brand" href="/"><span class="logo-chip"><img src="/assets/img/logo-ntp.webp" alt="PT Nusantara Turbin dan Propulsi" width="230" height="34"></span><span class="brand-sub">Internship<br>Program</span></a>
      <div>
        <span class="eyebrow"><?= e($eyebrow ?? 'Selamat datang') ?></span>
        <blockquote><?= $quote ?? '' ?></blockquote>
        <?php if (!empty($points)): ?>
          <div class="points">
            <?php foreach ($points as $p): ?><span><?= icon('checkCircle') ?><?= e($p) ?></span><?php endforeach ?>
          </div>
        <?php endif ?>
      </div>
      <p class="xs" style="opacity:.7">Foto: PT Nusantara Turbin dan Propulsi</p>
    </aside>
    <div class="auth-form"><?= $content ?></div>
  </div>
  <div class="toasts" id="toasts" aria-live="polite"></div>
  <?php foreach (Flash::pullAll() as $f): ?>
    <template data-flash="<?= e($f['type']) ?>"><?= e($f['message']) ?></template>
  <?php endforeach ?>
  <script src="<?= asset('assets/js/app.js') ?>"></script>
  <?= View::section('scripts') ?>
</body>
</html>
