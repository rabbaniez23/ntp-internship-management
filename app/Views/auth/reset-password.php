<?php
/** Buat password baru dari tautan reset sekali pakai. @var string $token @var ?array $row @var array $errors */
?>
<div class="auth-top"><a href="/login"><?= icon('arrowLeft', 'ico-sm') ?> Kembali ke Masuk</a><span></span></div>
<div class="inner">
  <div class="stat-ico" style="width:56px;height:56px;margin-bottom:20px"><?= icon('lock', 'ico-lg') ?></div>
  <h1>Buat password baru</h1>
  <?php if (!$row): ?>
    <div class="alert alert-error mt-24"><?= icon('alert') ?><p>Tautan ini tidak berlaku, sudah dipakai, atau kedaluwarsa. Minta tautan baru ke HR.</p></div>
    <a class="btn btn-primary btn-block btn-lg" href="/login">Kembali ke halaman masuk</a>
  <?php else: ?>
    <p class="muted">Untuk akun <strong><?= e($row['email']) ?></strong>. Tautan berlaku sampai <?= e(fmt_dt($row['expires_at'], true)) ?>.</p>
    <form method="post" action="/reset-password" class="mt-24" novalidate data-once>
      <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
      <div class="field"><label for="pw">Password baru</label><input class="input" type="password" id="pw" name="password" autocomplete="new-password" minlength="8" maxlength="72" required<?= invalid($errors, 'password') ?>><div class="help">Minimal 8 karakter, kombinasi huruf dan angka.</div><?= field_error($errors, 'password') ?></div>
      <div class="field"><label for="pw2">Ulangi password</label><input class="input" type="password" id="pw2" name="password_confirmation" autocomplete="new-password" required<?= invalid($errors, 'password_confirmation') ?>><?= field_error($errors, 'password_confirmation') ?></div>
      <button class="btn btn-primary btn-block btn-lg" type="submit">Simpan password</button>
    </form>
  <?php endif ?>
</div>
