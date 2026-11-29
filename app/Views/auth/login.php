<?php
/** @var array $errors @var array $old @var string $message */
?>
<div class="auth-top"><a href="/"><?= icon('arrowLeft', 'ico-sm') ?> Beranda</a><span class="muted">Belum punya akun? <a href="/register">Daftar</a></span></div>
<div class="inner">
  <h1>Masuk</h1>
  <p class="muted">Gunakan email dan password akunmu.</p>
  <?php if (!empty($message)): ?>
    <div class="alert alert-error" role="alert" tabindex="-1" id="loginError"><?= icon('alert') ?><p><?= e($message) ?></p></div>
  <?php endif ?>
  <form method="post" action="/login" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label for="email">Email</label>
      <div class="input-icon"><?= icon('mail') ?><input class="input" id="email" name="email" type="email" autocomplete="email" required placeholder="nama@email.com" value="<?= old($old, 'email') ?>"<?= !empty($message) ? ' aria-invalid="true" aria-describedby="loginError"' : '' ?>></div>
    </div>
    <div class="field">
      <div style="display:flex;justify-content:space-between;align-items:baseline"><label for="password" class="label">Password</label><a class="small" href="/password-help">Lupa password?</a></div>
      <div class="input-icon"><?= icon('lock') ?><input class="input" id="password" name="password" type="password" autocomplete="current-password" required style="padding-right:48px"><button type="button" class="toggle-pw" aria-controls="password" aria-label="Tampilkan password"><?= icon('eye') ?></button></div>
    </div>
    <button class="btn btn-primary btn-block btn-lg" type="submit">Masuk <?= icon('arrowRight') ?></button>
  </form>

  <?php if (demo_mode()): ?>
    <div class="divider">Masuk cepat</div>
    <div class="demo-accounts">
      <?php foreach ([
          ['peserta@demo.test', 'P', 'c3', 'Peserta'],
          ['hr@demo.test', 'HR', 'c1', 'HR'],
          ['dept@demo.test', 'D', 'c2', 'Departemen / Pembimbing'],
      ] as [$demoEmail, $ini, $tone, $label]): ?>
        <form method="post" action="/demo-login">
          <?= csrf_field() ?>
          <input type="hidden" name="email" value="<?= e($demoEmail) ?>">
          <button class="demo-acc" type="submit" style="width:100%"><span class="avatar sm <?= $tone ?>" aria-hidden="true"><?= $ini ?></span><span><strong><?= e($label) ?></strong><br><span class="xs muted"><?= e($demoEmail) ?></span></span><?= icon('chevronRight') ?></button>
        </form>
      <?php endforeach ?>
    </div>
  <?php endif ?>
</div>
