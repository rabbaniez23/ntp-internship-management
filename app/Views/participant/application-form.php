<?php
/**
 * P-02 Formulir lamaran 4 langkah.
 * @var ?array $app @var int $step @var array $errors @var array $old @var array $user @var array $profile
 * @var array $departments @var array $remaining @var array $levels @var ?int $quotaYear
 * @var array $requirements @var array $draftDocs @var array $currentDocs @var array $revisionNotes
 */

use App\Services\ApplicationService;
use App\Support\View;

$isNew = $app === null;
$id = $isNew ? 0 : (int) $app['id'];
$val = static function (string $key, mixed $fallback) use ($old): string {
    return e(array_key_exists($key, $old) ? $old[$key] : $fallback);
};
$isRevision = !$isNew && $app['status'] === 'revision_requested';
$requirements = $requirements ?? [];
$draftDocs = $draftDocs ?? [];
$currentDocs = $currentDocs ?? [];
$docFor = static fn (int $reqId) => $draftDocs[$reqId] ?? ($isRevision ? ($currentDocs[$reqId] ?? null) : null);
$stepLink = static fn (int $n) => $isNew ? null : "/participant/applications/{$id}/edit?step={$n}";
$step2HasError = (bool) array_intersect_key($errors, array_flip(['department_id', 'proposed_start_date', 'proposed_end_date', 'motivation']));
$requiredDone = 0;
$requiredTotal = 0;
foreach ($requirements as $rq) {
    if ((int) $rq['is_required'] === 1) {
        $requiredTotal++;
        if ($docFor((int) $rq['id'])) {
            $requiredDone++;
        }
    }
}
?>
<div class="page-head">
  <div>
    <ol class="crumbs"><li><a href="/participant/dashboard">Dashboard</a></li><li><a href="/participant/applications">Lamaran saya</a></li><li>Formulir</li></ol>
    <h1><?= $isRevision ? 'Perbaiki lamaran' : 'Formulir lamaran magang' ?></h1>
    <p><?= $isNew ? 'Isi data diri serta departemen dan periode, lalu simpan untuk melanjutkan ke unggah berkas.' : 'Draf tersimpan otomatis setiap kamu menekan Simpan. Lamaran baru diperiksa setelah kamu menekan “Kirim lamaran”.' ?></p>
  </div>
  <?= $isNew ? badge('draft') : badge($app['status']) . ($app['public_number'] ? ' <span class="badge badge-outline no-dot">' . e($app['public_number']) . '</span>' : '') ?>
</div>

<?php if ($isRevision && $revisionNotes): ?>
  <div class="alert alert-warning"><?= icon('edit') ?><div>
    <p><strong>Catatan revisi untuk versi <?= (int) $app['current_submission_version'] ?>:</strong></p>
    <?php foreach ($revisionNotes as $role => $rv): ?>
      <p class="mb-0"><?= $role === 'hr' ? 'HR' : e($app['department_name']) ?>: “<?= e($rv['public_reason']) ?>”</p>
    <?php endforeach ?>
    <p class="small mt-8 mb-0">Ganti berkas yang perlu diperbaiki. Berkas yang tidak diganti tetap dipakai dari versi sebelumnya.</p>
  </div></div>
<?php endif ?>

<?php if ($errors && $step === 4): ?>
  <div class="alert alert-error" role="alert" tabindex="-1" id="errSummary"><?= icon('alert') ?><div>
    <p><strong>Lamaran belum dapat dikirim:</strong></p>
    <?php foreach ($errors as $msg): ?><p class="mb-0">• <?= e($msg) ?></p><?php endforeach ?>
  </div></div>
<?php endif ?>

<div class="grid grid-main">
  <div class="card">
    <ol class="stepper" id="stepper">
      <?php foreach ([1 => 'Data diri', 2 => 'Departemen &amp; periode', 3 => 'Berkas', 4 => 'Tinjau &amp; kirim'] as $n => $label):
          $cur = $step <= 2 ? ($n === 1) : ($n === $step);
          $done = $step > 2 ? $n < $step : false; ?>
        <li<?= $cur ? ' aria-current="step"' : '' ?><?= $done ? ' class="done"' : '' ?> data-step-label="<?= $n ?>"><?php if ($stepLink($n) && !$cur): ?><a href="<?= e($stepLink($n)) ?>" style="color:inherit;text-decoration:none"><?= $label ?></a><?php else: ?><?= $label ?><?php endif ?></li>
      <?php endforeach ?>
    </ol>

    <?php if ($step <= 2): ?>
      <form method="post" action="<?= $isNew ? '/participant/applications' : "/participant/applications/{$id}/draft" ?>" novalidate id="draftForm">
        <?= csrf_field() ?>
        <?php if (!$isNew): ?><input type="hidden" name="expected_version" value="<?= (int) $app['version'] ?>"><?php endif ?>

        <fieldset data-step="1" style="border:0;padding:0;margin:0">
          <legend class="sr-only">Data diri</legend>
          <h2>Data diri</h2>
          <p class="muted small">Data ini disalin sebagai snapshot saat lamaran dikirim.</p>
          <div class="form-grid mt-16">
            <div class="field"><label for="f-name">Nama lengkap <span class="req">*</span></label><input class="input" id="f-name" name="name" value="<?= $val('name', $user['name']) ?>" required<?= invalid($errors, 'name') ?>><?= field_error($errors, 'name') ?></div>
            <div class="field"><label for="f-phone">No. HP aktif <span class="req">*</span></label><input class="input" id="f-phone" name="phone" type="tel" value="<?= $val('phone', $profile['phone']) ?>"<?= invalid($errors, 'phone') ?>><?= field_error($errors, 'phone') ?></div>
            <div class="field"><label for="f-campus">Kampus <span class="req">*</span></label><input class="input" id="f-campus" name="institution" value="<?= $val('institution', $profile['institution']) ?>"<?= invalid($errors, 'institution') ?>><?= field_error($errors, 'institution') ?></div>
            <div class="field"><label for="f-major">Program studi <span class="req">*</span></label><input class="input" id="f-major" name="study_program" value="<?= $val('study_program', $profile['study_program']) ?>"<?= invalid($errors, 'study_program') ?>><?= field_error($errors, 'study_program') ?></div>
            <div class="field"><label for="f-level">Jenjang pendidikan <span class="req">*</span></label>
              <select class="input" id="f-level" name="education_level"<?= invalid($errors, 'education_level') ?>>
                <option value="">Pilih jenjang</option>
                <?php $lv = $old['education_level'] ?? $profile['education_level'];
                foreach ($levels as $l): ?><option value="<?= e($l) ?>"<?= $lv === $l ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?>
              </select><?= field_error($errors, 'education_level') ?></div>
          </div>
          <div class="btn-row" data-js-only hidden><button type="button" class="btn btn-primary" data-goto="2">Lanjut <?= icon('arrowRight') ?></button></div>
        </fieldset>

        <fieldset data-step="2" style="border:0;padding:0;margin:0">
          <legend class="sr-only">Departemen dan periode</legend>
          <h2 class="mt-16">Departemen &amp; periode</h2>
          <p class="muted small">Pilih satu departemen tujuan dan usulan periode magang.<?php if (!$isNew && (int) $app['current_submission_version'] > 0): ?> Departemen tidak dapat diganti setelah lamaran pertama dikirim.<?php endif ?></p>
          <div class="label mt-16">Departemen tujuan <span class="req">*</span></div>
          <?php $deptVal = (string) ($old['department_id'] ?? ($app['department_id'] ?? ''));
          $locked = !$isNew && (int) $app['current_submission_version'] > 0; ?>
          <div class="radio-cards" role="radiogroup" aria-label="Departemen tujuan">
            <?php foreach ($departments as $d):
                if ($locked && (string) $d['id'] !== (string) $app['department_id']) { continue; }
                $ico = ['IT' => 'code', 'KEU' => 'coins', 'PMS' => 'megaphone', 'SDM' => 'heart'][$d['code']] ?? 'building'; ?>
              <label class="radio-card"><input type="radio" name="department_id" value="<?= (int) $d['id'] ?>"<?= $deptVal === (string) $d['id'] ? ' checked' : '' ?>><?= icon($ico, 'ico-lg') ?><strong><?= e($d['name']) ?></strong><?php if (isset($remaining[(int) $d['id']])): ?><span class="xs muted">Sisa kuota <?= e((string) $quotaYear) ?>: <?= (int) $remaining[(int) $d['id']] ?></span><?php endif ?></label>
            <?php endforeach ?>
          </div>
          <?= field_error($errors, 'department_id') ?>
          <p class="xs subtle mt-8">Sisa kuota bersifat informasi; kuota baru terpakai saat penempatan disahkan HR.</p>
          <div class="form-grid mt-16">
            <div class="field"><label for="f-start">Tanggal mulai <span class="req">*</span></label><input class="input" id="f-start" name="proposed_start_date" type="date" value="<?= $val('proposed_start_date', $app['proposed_start_date'] ?? '') ?>"<?= invalid($errors, 'proposed_start_date') ?>><?= field_error($errors, 'proposed_start_date') ?></div>
            <div class="field"><label for="f-end">Tanggal selesai <span class="req">*</span></label><input class="input" id="f-end" name="proposed_end_date" type="date" value="<?= $val('proposed_end_date', $app['proposed_end_date'] ?? '') ?>"<?= invalid($errors, 'proposed_end_date') ?>><?= field_error($errors, 'proposed_end_date') ?></div>
          </div>
          <div class="alert alert-info" id="duration" aria-live="polite"><?= icon('info') ?><p>Durasi minimal 3 bulan kalender, contoh 4 Januari – 3 April.</p></div>
          <div class="field"><label for="f-mot">Motivasi singkat <span class="muted small">(opsional)</span></label><textarea class="input" id="f-mot" name="motivation" maxlength="1000"<?= invalid($errors, 'motivation') ?>><?= $val('motivation', $app['motivation'] ?? '') ?></textarea><div class="help"><span id="motCount">0</span>/1000 karakter</div><?= field_error($errors, 'motivation') ?></div>
          <hr>
          <div class="btn-row" style="justify-content:space-between">
            <button type="button" class="btn btn-ghost" data-goto="1" data-js-only hidden><?= icon('arrowLeft') ?>Sebelumnya</button>
            <div class="btn-row">
              <?php if (!$isNew): ?><button type="submit" class="btn btn-secondary" name="next" value="stay">Simpan draf</button><?php endif ?>
              <button type="submit" class="btn btn-primary"><?= $isNew ? 'Simpan &amp; lanjut ke berkas' : 'Simpan &amp; lanjut' ?> <?= icon('arrowRight') ?></button>
            </div>
          </div>
        </fieldset>
      </form>

    <?php elseif ($step === 3): ?>
      <h2>Berkas lamaran</h2>
      <p class="muted small">Format PDF, maksimal 10 MB per file. Pilih file lalu tekan Unggah — satu berkas per unggahan.</p>
      <?php foreach ($requirements as $rq): $rid = (int) $rq['id']; $doc = $docFor($rid); $fromPrev = $doc && !isset($draftDocs[$rid]); ?>
        <div class="field mt-16">
          <div class="label"><?= e($rq['label']) ?> <?= (int) $rq['is_required'] === 1 ? '<span class="req">*</span>' : '<span class="muted small">(opsional)</span>' ?></div>
          <?php if ($doc): ?>
            <div class="file-row" style="margin-bottom:10px"><span class="f-ico">PDF</span><div class="f-body"><div class="f-name"><?= e($doc['original_name']) ?></div><div class="f-meta"><?= e(file_size((int) $doc['size_bytes'])) ?> · <?= $fromPrev ? 'dipakai dari versi ' . (int) $app['current_submission_version'] : 'terunggah ' . e(fmt_dt($doc['updated_at'] ?? $doc['created_at'], true)) ?></div></div><a class="btn btn-ghost btn-sm" href="/files/<?= (int) $doc['file_id'] ?>/download"><?= icon('download', 'ico-sm') ?>Unduh</a></div>
          <?php endif ?>
          <form method="post" action="/participant/applications/<?= $id ?>/documents" enctype="multipart/form-data" class="upload-form">
            <?= csrf_field() ?>
            <input type="hidden" name="expected_version" value="<?= (int) $app['version'] ?>">
            <input type="hidden" name="requirement_id" value="<?= $rid ?>">
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) $rq['max_size_bytes'] ?>">
            <label class="dropzone<?= isset($errors['file_' . $rid]) ? ' has-error' : '' ?>" data-max-mb="<?= intdiv((int) $rq['max_size_bytes'], 1048576) ?>"><span class="dz-ico"><?= icon('upload', 'ico-lg') ?></span><span class="dz-body"><span class="dz-title"><?= $doc ? 'Ganti file' : 'Pilih atau seret file' ?> <?= e(mb_strtolower($rq['label'])) ?></span><span class="dz-meta" style="display:block"><?= isset($errors['file_' . $rid]) ? e($errors['file_' . $rid]) : 'PDF · maks. ' . intdiv((int) $rq['max_size_bytes'], 1048576) . ' MB' . ($rq['description'] ? ' · ' . e($rq['description']) : '') ?></span></span><span class="btn btn-ghost btn-sm">Pilih file</span><input type="file" name="file" accept="application/pdf,.pdf" aria-label="Unggah <?= e($rq['label']) ?>"></label>
            <button class="btn btn-secondary btn-sm mt-8" type="submit" data-upload-btn><?= icon('upload', 'ico-sm') ?>Unggah</button>
          </form>
        </div>
      <?php endforeach ?>
      <hr>
      <div class="btn-row" style="justify-content:space-between">
        <a class="btn btn-ghost" href="/participant/applications/<?= $id ?>/edit?step=1"><?= icon('arrowLeft') ?>Sebelumnya</a>
        <a class="btn btn-primary" href="/participant/applications/<?= $id ?>/edit?step=4">Lanjut ke tinjau <?= icon('arrowRight') ?></a>
      </div>

    <?php else: ?>
      <h2>Tinjau &amp; kirim</h2>
      <p class="muted small">Pastikan data sudah benar. Setelah dikirim, HR dan departemen akan meninjau berkasmu.</p>
      <h3 class="mt-24">Data diri</h3>
      <div class="kv"><span>Nama</span><span><?= e($user['name']) ?></span></div>
      <div class="kv"><span>Email</span><span><?= e($user['email']) ?></span></div>
      <div class="kv"><span>No. HP</span><span><?= e($profile['phone'] ?: '—') ?></span></div>
      <div class="kv"><span>Kampus</span><span><?= e($profile['institution'] ?: '—') ?></span></div>
      <div class="kv"><span>Program studi</span><span><?= e(study_label($profile['education_level'] ?? '', $profile['study_program'] ?? '') ?: '—') ?></span></div>
      <h3 class="mt-24">Departemen &amp; periode</h3>
      <div class="kv"><span>Departemen</span><span><?= e($app['department_name']) ?></span></div>
      <div class="kv"><span>Periode</span><span><?= e(fmt_date($app['proposed_start_date'])) ?> – <?= e(fmt_date($app['proposed_end_date'])) ?></span></div>
      <h3 class="mt-24">Berkas</h3>
      <?php foreach ($requirements as $rq): $doc = $docFor((int) $rq['id']); ?>
        <div class="kv"><span><?= e($rq['label']) ?></span><span><?= $doc ? e($doc['original_name']) : ((int) $rq['is_required'] === 1 ? '<span style="color:var(--color-danger)">Belum diunggah</span>' : '<span class="muted">Tidak dilampirkan</span>') ?></span></div>
      <?php endforeach ?>
      <form method="post" action="/participant/applications/<?= $id ?>/submit" class="mt-24" id="submitForm">
        <?= csrf_field() ?>
        <?= operation_field() ?>
        <input type="hidden" name="expected_version" value="<?= (int) $app['version'] ?>">
        <div class="field"><label class="check"><input type="checkbox" name="confirm" value="1"<?= invalid($errors, 'confirm') ?>> Saya menyatakan data dan berkas yang saya kirim benar.</label><?= field_error($errors, 'confirm') ?></div>
        <hr>
        <div class="btn-row" style="justify-content:space-between">
          <a class="btn btn-ghost" href="/participant/applications/<?= $id ?>/edit?step=3"><?= icon('arrowLeft') ?>Sebelumnya</a>
          <button type="submit" class="btn btn-primary btn-lg" data-once><?= icon('send') ?><?= $isRevision ? 'Kirim berkas revisi' : 'Kirim lamaran' ?></button>
        </div>
      </form>
    <?php endif ?>
  </div>

  <aside class="stack">
    <div class="card">
      <h3>Checklist berkas</h3>
      <?php if ($isNew): ?>
        <p class="small muted">Unggah berkas tersedia setelah draf disimpan.</p>
      <?php else: ?>
        <ul class="checklist">
          <?php foreach ($requirements as $rq): $ok = (bool) $docFor((int) $rq['id']); ?>
            <li><?= icon($ok ? 'checkCircle' : 'clock', $ok ? 'ok' : 'wait') ?><span><?= e($rq['label']) ?><?= (int) $rq['is_required'] === 1 ? '' : ' <span class="muted small">(opsional)</span>' ?></span></li>
          <?php endforeach ?>
        </ul>
        <div class="meter green mt-8"><span style="width:<?= $requiredTotal ? (int) round($requiredDone / $requiredTotal * 100) : 0 ?>%"></span></div>
        <p class="xs muted mt-8"><?= $requiredDone ?> dari <?= $requiredTotal ?> berkas wajib</p>
      <?php endif ?>
    </div>
    <div class="card">
      <h3>Tips</h3>
      <ul class="ticks small" style="margin:12px 0 0">
        <li><?= icon('checkCircle') ?><span>Pastikan surat pengantar sudah ditandatangani dan bercap kampus.</span></li>
        <li><?= icon('checkCircle') ?><span>Durasi minimal 3 bulan kalender, contoh 4 Jan – 3 Apr.</span></li>
        <li><?= icon('checkCircle') ?><span>Gunakan nama file yang jelas, mis. CV_NamaLengkap.pdf.</span></li>
      </ul>
    </div>
  </aside>
</div>

<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  (function () {
    var $ = function (id) { return document.getElementById(id); };
    var fmt = function (d) { return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }); };

    // Langkah 1 ↔ 2 dalam satu form (tanpa JS keduanya tampil).
    var steps = document.querySelectorAll('fieldset[data-step]');
    if (steps.length) {
      document.querySelectorAll('[data-js-only]').forEach(function (el) { el.hidden = false; });
      var show = function (n) {
        steps.forEach(function (f) { f.hidden = f.dataset.step !== String(n); });
        document.querySelectorAll('#stepper li').forEach(function (li) {
          var k = +li.dataset.stepLabel;
          li.classList.toggle('done', k < n);
          if (k === n) li.setAttribute('aria-current', 'step'); else li.removeAttribute('aria-current');
        });
      };
      show(<?= $step2HasError ? 2 : 1 ?>);
      document.querySelectorAll('[data-goto]').forEach(function (b) { b.addEventListener('click', function () { show(+b.dataset.goto); }); });
    }

    // Petunjuk durasi minimal 3 bulan kalender (server tetap memvalidasi).
    var s = $('f-start'), e = $('f-end'), box = $('duration');
    function addMonths(d, m) { var y = d.getFullYear(), mo = d.getMonth() + m, last = new Date(y, mo + 1, 0).getDate(); return new Date(y, mo, Math.min(d.getDate(), last)); }
    function duration() {
      if (!s || !s.value || !e.value) return;
      var a = new Date(s.value + 'T00:00'), b = new Date(e.value + 'T00:00');
      if (b <= a) { box.className = 'alert alert-error'; box.innerHTML = NTP.icon('alert') + '<p>Tanggal selesai harus setelah tanggal mulai.</p>'; return; }
      var min = addMonths(a, 3); min.setDate(min.getDate() - 1);
      if (b < min) { box.className = 'alert alert-error'; box.innerHTML = NTP.icon('alert') + '<p>Durasi kurang dari 3 bulan kalender. Tanggal selesai paling cepat <strong>' + fmt(min) + '</strong>.</p>'; }
      else { box.className = 'alert alert-success'; box.innerHTML = NTP.icon('checkCircle') + '<p>Periode ' + fmt(a) + ' – ' + fmt(b) + ' memenuhi syarat minimal 3 bulan kalender.</p>'; }
    }
    if (s) { s.addEventListener('change', duration); e.addEventListener('change', duration); duration(); }
    var mot = $('f-mot'); if (mot) { var mc = function () { $('motCount').textContent = mot.value.length; }; mot.addEventListener('input', mc); mc(); }

    // Unggah otomatis setelah file valid dipilih (tombol Unggah tetap ada tanpa JS).
    document.querySelectorAll('.upload-form').forEach(function (f) {
      var input = f.querySelector('input[type=file]'), dz = f.querySelector('.dropzone'), btn = f.querySelector('[data-upload-btn]');
      btn.hidden = true;
      input.addEventListener('change', function () {
        setTimeout(function () {
          if (dz.classList.contains('has-file')) { dz.querySelector('.dz-title').textContent = 'Mengunggah…'; f.submit(); }
        }, 0);
      });
    });

    // Cegah klik ganda tombol kirim (server tetap idempoten).
    var sf = $('submitForm');
    if (sf) sf.addEventListener('submit', function () { var b = sf.querySelector('[data-once]'); setTimeout(function () { b.disabled = true; b.textContent = 'Mengirim…'; }, 0); });
    var es = $('errSummary'); if (es) es.focus();
  })();
</script>
<?php View::end() ?>
