<?php
/** @var array $user @var ?array $profile @var ?array $app @var array $levels @var array $errors @var array $old @var array $pwErrors */

use App\Support\Auth;
use App\Support\Menu;

$val = static fn (string $k, mixed $fallback) => e(array_key_exists($k, $old) ? $old[$k] : $fallback);
$isParticipant = $user['role'] === 'participant';
?>
<div class="page-head"><div><ol class="crumbs"><li><a href="<?= e(Auth::homeUrl($user)) ?>">Dashboard</a></li><li>Profil</li></ol><h1>Profil saya</h1><p><?= $isParticipant ? 'Perubahan profil tidak mengubah snapshot lamaran yang sudah dikirim.' : 'Data akunmu. Perubahan role dan departemen dilakukan oleh HR pengelola.' ?></p></div></div>

<div class="grid grid-side">
  <aside class="stack">
    <div class="card" style="text-align:center">
      <span style="display:flex;justify-content:center;margin-bottom:12px"><?= avatar($user['name'], 'xl') ?></span>
      <h2 class="mb-0"><?= e($user['name']) ?></h2>
      <p class="muted small"><?= e($user['email']) ?></p>
      <span class="badge badge-brand no-dot"><?= e(Menu::roleLabel($user)) ?></span>
      <hr>
      <?php if ($user['last_login_at']): ?><div class="kv"><span>Masuk terakhir</span><span><?= e(fmt_dt($user['last_login_at'], true)) ?></span></div><?php endif ?>
      <?php if ($app): ?><div class="kv"><span>Lamaran</span><span><a href="/participant/applications/<?= (int) $app['id'] ?>"><?= e($app['public_number']) ?></a></span></div><?php endif ?>
    </div>
  </aside>
  <div class="stack">
    <form class="card" method="post" action="/profile" novalidate>
      <?= csrf_field() ?>
      <h2>Data pribadi</h2>
      <div class="form-grid mt-16">
        <div class="field"><label for="p1">Nama lengkap</label><input class="input" id="p1" name="name" value="<?= $val('name', $user['name']) ?>"<?= invalid($errors, 'name') ?>><?= field_error($errors, 'name') ?></div>
        <div class="field"><label for="p2">Email</label><input class="input" id="p2" value="<?= e($user['email']) ?>" readonly aria-describedby="p2h"><div class="help" id="p2h">Perubahan email melalui HR.</div></div>
        <?php if ($isParticipant): ?>
          <div class="field"><label for="p3">No. HP</label><input class="input" id="p3" name="phone" type="tel" value="<?= $val('phone', $profile['phone']) ?>"<?= invalid($errors, 'phone') ?>><?= field_error($errors, 'phone') ?></div>
          <div class="field"><label for="p4">Kampus</label><input class="input" id="p4" name="institution" value="<?= $val('institution', $profile['institution']) ?>"<?= invalid($errors, 'institution') ?>><?= field_error($errors, 'institution') ?></div>
          <div class="field"><label for="p5">Program studi</label><input class="input" id="p5" name="study_program" value="<?= $val('study_program', $profile['study_program']) ?>"<?= invalid($errors, 'study_program') ?>><?= field_error($errors, 'study_program') ?></div>
          <div class="field"><label for="p6">Jenjang pendidikan</label><select class="input" id="p6" name="education_level"><option value="">Pilih jenjang</option>
            <?php $lv = $old['education_level'] ?? $profile['education_level']; foreach ($levels as $l): ?><option<?= $lv === $l ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?>
          </select><?= field_error($errors, 'education_level') ?></div>
        <?php endif ?>
      </div>
      <button class="btn btn-primary" type="submit">Simpan perubahan</button>
    </form>
    <form class="card" method="post" action="/account/password" novalidate>
      <?= csrf_field() ?>
      <h2>Ganti password</h2>
      <div class="form-grid mt-16">
        <div class="field span-2"><label for="c1">Password saat ini</label><input class="input" id="c1" name="current_password" type="password" autocomplete="current-password"<?= invalid($pwErrors, 'current_password') ?>><?= field_error($pwErrors, 'current_password') ?></div>
        <div class="field"><label for="c2">Password baru</label><input class="input" id="c2" name="new_password" type="password" autocomplete="new-password"<?= invalid($pwErrors, 'new_password') ?>><div class="help">8–64 karakter.</div><?= field_error($pwErrors, 'new_password') ?></div>
        <div class="field"><label for="c3">Konfirmasi password baru</label><input class="input" id="c3" name="new_password_confirmation" type="password" autocomplete="new-password"<?= invalid($pwErrors, 'new_password_confirmation') ?>><?= field_error($pwErrors, 'new_password_confirmation') ?></div>
      </div>
      <button class="btn btn-secondary" type="submit"><?= icon('lock') ?>Perbarui password</button>
    </form>
  </div>
</div>
