<?php
/** @var array $errors @var array $old */
use App\Support\View;
?>
<div class="auth-top"><a href="/"><?= icon('arrowLeft', 'ico-sm') ?> Beranda</a><span class="muted">Sudah punya akun? <a href="/login">Masuk</a></span></div>
<div class="inner">
  <h1>Daftar</h1>
  <p class="muted">Kolom bertanda <span class="req">*</span> wajib diisi.</p>
  <?php if ($errors): ?>
    <div class="alert alert-error" id="summary" role="alert" tabindex="-1"><?= icon('alert') ?><p>Ada <?= count($errors) ?> kolom yang perlu diperbaiki sebelum akun dibuat.</p></div>
  <?php endif ?>
  <form method="post" action="/register" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label for="name">Nama lengkap <span class="req">*</span></label>
      <div class="input-icon"><?= icon('user') ?><input class="input" id="name" name="name" type="text" autocomplete="name" required value="<?= old($old, 'name') ?>"<?= invalid($errors, 'name') ?>></div>
      <?= field_error($errors, 'name') ?>
    </div>
    <div class="field">
      <label for="email">Email <span class="req">*</span></label>
      <div class="input-icon"><?= icon('mail') ?><input class="input" id="email" name="email" type="email" autocomplete="email" required placeholder="nama@email.com" value="<?= old($old, 'email') ?>"<?= invalid($errors, 'email') ?>></div>
      <?= field_error($errors, 'email') ?>
    </div>
    <div class="field">
      <label for="password">Password <span class="req">*</span></label>
      <div class="input-icon"><?= icon('lock') ?><input class="input" id="password" name="password" type="password" autocomplete="new-password" required style="padding-right:48px" aria-describedby="pw-help<?= isset($errors['password']) ? ' password-err' : '' ?>"<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>><button type="button" class="toggle-pw" aria-controls="password" aria-label="Tampilkan password"><?= icon('eye') ?></button></div>
      <div class="pw-meter" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
      <div class="help" id="pw-help">8–64 karakter. Kombinasikan huruf besar, angka, dan simbol agar lebih kuat.</div>
      <?= field_error($errors, 'password') ?>
    </div>
    <div class="field">
      <label for="password_confirmation">Konfirmasi password <span class="req">*</span></label>
      <div class="input-icon"><?= icon('lock') ?><input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required<?= invalid($errors, 'password_confirmation') ?>></div>
      <?= field_error($errors, 'password_confirmation') ?>
    </div>
    <div class="field">
      <label class="check"><input type="checkbox" name="agree" value="1"<?= ($old['agree'] ?? '') === '1' ? ' checked' : '' ?><?= invalid($errors, 'agree') ?>> <span>Saya menyetujui ketentuan program dan pemrosesan data pribadi untuk keperluan seleksi magang.</span></label>
      <?= field_error($errors, 'agree') ?>
    </div>
    <button class="btn btn-primary btn-block btn-lg" type="submit">Buat akun <?= icon('arrowRight') ?></button>
  </form>
  <p class="xs subtle mt-16">Akun baru otomatis berperan sebagai peserta. Akun HR dan departemen dibuat oleh HR.</p>
</div>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  (function () {
    var pw = document.getElementById('password'), colors = ['#B91C1C', '#E3A11A', '#1D4ED8', '#166534'];
    pw.addEventListener('input', function () {
      var p = pw.value, s = 0;
      if (p.length >= 8) s++; if (/[A-Z]/.test(p) && /[a-z]/.test(p)) s++; if (/\d/.test(p)) s++; if (/[^\w]/.test(p)) s++;
      document.querySelectorAll('.pw-meter i').forEach(function (b, i) { b.style.background = i < s ? colors[s - 1] : ''; });
    });
    var sum = document.getElementById('summary'); if (sum) sum.focus();
  })();
</script>
<?php View::end() ?>
