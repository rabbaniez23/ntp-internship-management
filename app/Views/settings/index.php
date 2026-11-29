<?php
/**
 * H-11 Pengaturan. @var string $tab @var bool $canManage @var array $accounts @var array $departments @var array $requirements
 * @var array $errors @var array $old @var ?string $resetLink @var ?string $openForm @var array $activeDepts
 */
use App\Support\Auth;
use App\Support\Config;

$me = (int) Auth::id();
$tabs = ['accounts' => ['users', 'Akun internal'], 'departments' => ['building', 'Departemen'], 'requirements' => ['clipboard', 'Checklist berkas'], 'reports' => ['clock', 'Tenggat laporan']];
$o = static fn (string $form, string $k, string $d = '') => e($openForm === $form ? (string) ($old[$k] ?? $d) : $d);
$err = static fn (string $form) => $openForm === $form ? $errors : [];
$dis = $canManage ? '' : ' disabled';
?>
<div class="page-head"><div><ol class="crumbs"><li><a href="/hr/dashboard">Dashboard</a></li><li>Pengaturan</li></ol><h1>Pengaturan</h1><p>Menu sensitif hanya untuk HR pengelola. Perubahan tidak mengubah snapshot lamaran lama.</p></div></div>

<?php if (!$canManage): ?><div class="alert alert-warning"><?= icon('lock') ?><p>Akunmu dapat melihat pengaturan, tetapi perubahan hanya dapat dilakukan oleh <strong>HR pengelola</strong>.</p></div><?php endif ?>
<?php if ($resetLink): ?>
  <?php $link = rtrim((string) Config::get('app.url'), '/') . '/reset-password?token=' . $resetLink; ?>
  <div class="alert alert-success"><?= icon('lock') ?><div><p class="mb-0"><strong>Tautan reset password (hanya ditampilkan sekali, berlaku <?= \App\Services\SettingsService::RESET_HOURS ?> jam):</strong></p>
    <p class="mb-0" style="word-break:break-all"><code><?= e($link) ?></code></p>
    <p class="small mb-0">Kirim tautan ini secara manual melalui kanal organisasi yang terverifikasi. Tautan tidak disimpan dan tidak dapat ditampilkan ulang.</p></div></div>
<?php endif ?>

<div class="grid grid-side">
  <aside class="card card-flush">
    <ul class="side-nav" style="padding:12px">
      <?php foreach ($tabs as $k => [$ico, $label]): ?>
        <li><a href="/hr/settings?tab=<?= $k ?>"<?= $tab === $k ? ' aria-current="true"' : '' ?>><?= icon($ico) ?><?= e($label) ?></a></li>
      <?php endforeach ?>
    </ul>
  </aside>

  <div>
  <?php if ($tab === 'accounts'): ?>
    <section class="card">
      <div class="card-head"><div><h2>Akun internal</h2><div class="sub">Akun HR dan departemen. Peserta mendaftar sendiri.</div></div><button class="btn btn-primary" type="button" data-modal="accDlg"<?= $dis ?>><?= icon('plus') ?>Tambah akun</button></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Nama</th><th>Role</th><th>Departemen</th><th>Kapabilitas</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($accounts as $a): ?>
            <tr><td><span class="person"><?= avatar($a['name'], 'sm') ?><span><span class="name"><?= e($a['name']) ?><?= (int) $a['id'] === $me ? ' (kamu)' : '' ?></span><span class="sub"><?= e($a['email']) ?></span></span></span></td>
              <td><?= $a['role'] === 'hr' ? 'HR' : 'Departemen' ?></td><td><?= e((string) ($a['department_name'] ?? '—')) ?></td>
              <td><?= (int) $a['can_manage_accounts'] === 1 ? '<span class="badge badge-brand no-dot">Pengelola</span>' : '<span class="badge badge-outline no-dot">Standar</span>' ?></td>
              <td><?= (int) $a['is_active'] === 1 ? badge('active') : badge('cancelled', 'Nonaktif') ?></td>
              <td class="text-right nowrap">
                <?php if ($canManage && (int) $a['id'] !== $me): ?>
                  <?php if ((int) $a['is_active'] === 1): ?>
                    <form method="post" action="/hr/accounts/<?= (int) $a['id'] ?>/reset-link" style="display:inline" data-once><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('lock', 'ico-sm') ?>Tautan reset</button></form>
                  <?php endif ?>
                  <form method="post" action="/hr/accounts/<?= (int) $a['id'] ?>/active" style="display:inline" data-once><?= csrf_field() ?><input type="hidden" name="active" value="<?= (int) $a['is_active'] === 1 ? '0' : '1' ?>"><button class="btn <?= (int) $a['is_active'] === 1 ? 'btn-danger-ghost' : 'btn-secondary' ?> btn-sm" type="submit"><?= (int) $a['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                <?php endif ?>
              </td></tr>
          <?php endforeach ?>
        </tbody>
      </table></div>
      <p class="xs subtle mt-16"><?= icon('info', 'ico-sm') ?> Akun baru dibuat tanpa password yang diketahui siapa pun; pemilik akun mengatur password sendiri lewat tautan reset sekali pakai.</p>
    </section>
    <?php if ($canManage): ?>
    <dialog class="modal" id="accDlg" aria-labelledby="acT"<?= $openForm === 'account' ? ' data-open' : '' ?>>
      <form method="post" action="/hr/accounts" data-once>
        <?= csrf_field() ?>
        <div class="modal-head"><span class="m-ico"><?= icon('user') ?></span><div><h2 id="acT">Tambah akun internal</h2><p>Setelah disimpan, sistem menampilkan tautan untuk membuat password.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
        <div class="modal-body">
          <div class="form-grid">
            <div class="field"><label for="anm">Nama <span class="req">*</span></label><input class="input" id="anm" name="name" value="<?= $o('account', 'name') ?>"<?= invalid($err('account'), 'name') ?>><?= field_error($err('account'), 'name') ?></div>
            <div class="field"><label for="aem">Email <span class="req">*</span></label><input class="input" id="aem" type="email" name="email" value="<?= $o('account', 'email') ?>"<?= invalid($err('account'), 'email') ?>><?= field_error($err('account'), 'email') ?></div>
            <div class="field"><label for="arl">Role <span class="req">*</span></label><select class="input" id="arl" name="role"><option value="department"<?= ($old['role'] ?? '') !== 'hr' ? ' selected' : '' ?>>Departemen / pembimbing</option><option value="hr"<?= ($old['role'] ?? '') === 'hr' ? ' selected' : '' ?>>HR</option></select><?= field_error($err('account'), 'role') ?></div>
            <div class="field"><label for="adp">Departemen</label><select class="input" id="adp" name="department_id"><option value="">—</option><?php foreach ($activeDepts as $d): ?><option value="<?= (int) $d['id'] ?>"<?= (string) ($old['department_id'] ?? '') === (string) $d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach ?></select><div class="help">Wajib untuk akun departemen.</div><?= field_error($err('account'), 'department_id') ?></div>
          </div>
          <label class="check small"><input type="checkbox" name="can_manage_accounts" value="1"<?= !empty($old['can_manage_accounts']) ? ' checked' : '' ?>>Jadikan HR pengelola (dapat mengubah pengaturan &amp; akun)</label>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Simpan akun</button></div>
      </form>
    </dialog>
    <?php endif ?>

  <?php elseif ($tab === 'departments'): ?>
    <section class="card">
      <div class="card-head"><div><h2>Departemen</h2><div class="sub">Departemen nonaktif tidak bisa dipilih pelamar baru. Riwayat tidak dihapus.</div></div><button class="btn btn-primary" type="button" data-modal="deptDlg"<?= $dis ?>><?= icon('plus') ?>Tambah departemen</button></div>
      <ul class="list">
        <?php foreach ($departments as $d): ?>
          <li><span class="person"><span class="stat-ico"><?= icon('building') ?></span><span><span class="name"><?= e($d['name']) ?> <span class="muted small">· <?= e($d['code']) ?></span></span><span class="sub"><?= (int) $d['staff'] ?> akun departemen aktif<?= (int) $d['is_active'] === 1 ? '' : ' · nonaktif' ?></span></span></span>
            <?php if ($canManage): ?><button class="btn btn-ghost btn-sm" type="button" data-modal="deptDlg<?= (int) $d['id'] ?>">Ubah</button><?php endif ?></li>
        <?php endforeach ?>
      </ul>
    </section>
    <?php if ($canManage): foreach (array_merge([['id' => '', 'code' => '', 'name' => '', 'is_active' => 1]], $departments) as $d): $f = 'dept' . $d['id']; ?>
      <dialog class="modal" id="deptDlg<?= e((string) $d['id']) ?>" aria-labelledby="dT<?= e((string) $d['id']) ?>"<?= $openForm === $f ? ' data-open' : '' ?>>
        <form method="post" action="/hr/settings/departments" data-once>
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string) $d['id']) ?>">
          <div class="modal-head"><span class="m-ico"><?= icon('building') ?></span><div><h2 id="dT<?= e((string) $d['id']) ?>"><?= $d['id'] ? 'Ubah departemen' : 'Tambah departemen' ?></h2><p>Kuota departemen diatur di menu Kuota tahunan.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
          <div class="modal-body"><div class="form-grid">
            <div class="field"><label>Kode <span class="req">*</span></label><input class="input" name="code" maxlength="10" value="<?= $o($f, 'code', (string) $d['code']) ?>"<?= invalid($err($f), 'code') ?>><?= field_error($err($f), 'code') ?></div>
            <div class="field"><label>Nama <span class="req">*</span></label><input class="input" name="name" maxlength="120" value="<?= $o($f, 'name', (string) $d['name']) ?>"<?= invalid($err($f), 'name') ?>><?= field_error($err($f), 'name') ?></div>
          </div>
          <label class="check small"><input type="checkbox" name="is_active" value="1"<?= (int) $d['is_active'] === 1 ? ' checked' : '' ?>>Aktif (dapat dipilih pelamar)</label><?= field_error($err($f), 'is_active') ?></div>
          <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
      </dialog>
    <?php endforeach; endif ?>

  <?php elseif ($tab === 'requirements'): ?>
    <section class="card">
      <div class="card-head"><div><h2>Checklist berkas</h2><div class="sub">Berlaku untuk lamaran baru; lamaran yang sudah dikirim tetap memakai checklist saat dikirim.</div></div><button class="btn btn-primary" type="button" data-modal="reqDlg"<?= $dis ?>><?= icon('plus') ?>Tambah berkas</button></div>
      <ul class="list mt-16">
        <?php foreach ($requirements as $q): ?>
          <li><span><strong><?= e($q['label']) ?></strong> <span class="muted small">· <?= e($q['code']) ?></span><span class="sub">PDF · maks. <?= (int) round($q['max_size_bytes'] / 1048576) ?> MB · <?= (int) $q['is_required'] === 1 ? 'wajib' : 'opsional' ?><?= (int) $q['is_active'] === 1 ? '' : ' · nonaktif' ?><?= $q['description'] ? ' · ' . e($q['description']) : '' ?></span></span>
            <?php if ($canManage): ?><button class="btn btn-ghost btn-sm" type="button" data-modal="reqDlg<?= (int) $q['id'] ?>">Ubah</button><?php endif ?></li>
        <?php endforeach ?>
      </ul>
    </section>
    <?php if ($canManage): foreach (array_merge([['id' => '', 'code' => '', 'label' => '', 'description' => '', 'is_required' => 1, 'is_active' => 1, 'sort_order' => 50, 'max_size_bytes' => 10485760]], $requirements) as $q): $f = 'req' . $q['id']; ?>
      <dialog class="modal" id="reqDlg<?= e((string) $q['id']) ?>" aria-labelledby="rT<?= e((string) $q['id']) ?>"<?= $openForm === $f ? ' data-open' : '' ?>>
        <form method="post" action="/hr/settings/document-requirements" data-once>
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string) $q['id']) ?>">
          <div class="modal-head"><span class="m-ico"><?= icon('clipboard') ?></span><div><h2 id="rT<?= e((string) $q['id']) ?>"><?= $q['id'] ? 'Ubah berkas' : 'Tambah berkas' ?></h2><p>Hanya memengaruhi lamaran yang belum pernah dikirim.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
          <div class="modal-body"><div class="form-grid">
            <div class="field"><label>Kode <span class="req">*</span></label><input class="input" name="code" maxlength="40" value="<?= $o($f, 'code', (string) $q['code']) ?>"<?= invalid($err($f), 'code') ?>><?= field_error($err($f), 'code') ?></div>
            <div class="field"><label>Nama berkas <span class="req">*</span></label><input class="input" name="label" maxlength="150" value="<?= $o($f, 'label', (string) $q['label']) ?>"<?= invalid($err($f), 'label') ?>><?= field_error($err($f), 'label') ?></div>
            <div class="field"><label>Urutan</label><input class="input" type="number" min="0" name="sort_order" value="<?= $o($f, 'sort_order', (string) $q['sort_order']) ?>"><?= field_error($err($f), 'sort_order') ?></div>
            <div class="field"><label>Ukuran maksimal (MB)</label><input class="input" type="number" min="1" max="10" name="max_mb" value="<?= $o($f, 'max_mb', (string) round($q['max_size_bytes'] / 1048576)) ?>"><?= field_error($err($f), 'max_mb') ?></div>
          </div>
          <div class="field"><label>Keterangan</label><input class="input" name="description" maxlength="500" value="<?= $o($f, 'description', (string) $q['description']) ?>"></div>
          <label class="check small"><input type="checkbox" name="is_required" value="1"<?= (int) $q['is_required'] === 1 ? ' checked' : '' ?>>Wajib diunggah</label>
          <label class="check small mt-8"><input type="checkbox" name="is_active" value="1"<?= (int) $q['is_active'] === 1 ? ' checked' : '' ?>>Aktif</label></div>
          <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
      </dialog>
    <?php endforeach; endif ?>

  <?php else: ?>
    <section class="card">
      <h2>Tenggat laporan</h2>
      <div class="kv mt-16"><span>Periode laporan mingguan</span><span>Blok 7 hari sejak tanggal mulai magang</span></div>
      <div class="kv"><span>Tenggat mingguan</span><span>2 hari setelah akhir minggu, 23.59 WIB</span></div>
      <div class="kv"><span>Kiriman terlambat</span><span>Tetap diterima, ditandai “Terlambat”</span></div>
      <div class="kv"><span>Laporan akhir</span><span>Wajib disetujui sebelum magang dinyatakan selesai</span></div>
      <p class="xs subtle mt-16"><?= icon('info', 'ico-sm') ?> Aturan ini mengikuti kebijakan default program (D-10, D-11). Perubahan kebijakan dicatat di dokumen keputusan sebelum diterapkan.</p>
    </section>
  <?php endif ?>
  </div>
</div>
