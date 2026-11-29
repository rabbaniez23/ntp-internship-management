<?php
/**
 * Panel tahap seleksi lanjutan di detail kandidat: jadwal pertemuan, keputusan akhir, hentikan seleksi.
 * Variabel dari review/show (get_defined_vars).
 */
use App\Support\View;

$id = (int) $app['id'];
$st = $app['status'];
$fOld = $openForm === 'final' ? $old : [];
$fErr = $openForm === 'final' ? $errors : [];
$fDecision = $fOld['decision'] ?? 'approved';
?>
<?php if ($meeting): ?>
  <div class="card">
    <h3>Pertemuan terjadwal</h3>
    <?php $mp = local_parts($meeting['starts_at']); ?>
    <div class="meeting">
      <div class="date-tile"><div class="mo"><?= e($mp['mo']) ?></div><div class="dy"><?= e($mp['dy']) ?></div><div class="wk"><?= e(mb_substr($mp['wk'], 0, 3)) ?></div></div>
      <div class="m-body"><div class="m-meta"><span><?= icon('clock', 'ico-sm') ?><?= e(fmt_time_range($meeting['starts_at'], $meeting['ends_at'])) ?></span><span><?= icon($meeting['mode'] === 'online' ? 'video' : 'pin', 'ico-sm') ?><?= $meeting['mode'] === 'online' ? 'Daring' : e((string) $meeting['location']) ?></span></div></div>
    </div>
    <a class="btn btn-secondary btn-block mt-16" href="/meetings/<?= (int) $meeting['id'] ?>">Buka pertemuan</a>
  </div>
<?php endif ?>

<?php if ($isHr && $st === 'document_approved'): ?>
  <form class="card" method="post" action="/hr/applications/<?= $id ?>/meetings" id="jadwal" data-once novalidate>
    <?= csrf_field() ?><input type="hidden" name="expected_version" value="<?= (int) $app['version'] ?>">
    <h3>Jadwalkan pertemuan</h3>
    <p class="small muted">Wajib dihadiri peserta, minimal satu HR, dan minimal satu perwakilan <?= e($app['department_name']) ?>. Sistem mencegah jadwal bentrok.</p>
    <?php if ($openForm === 'schedule' && $errors): ?><div class="alert alert-error"><?= icon('alert') ?><p>Periksa kembali isian jadwal.</p></div><?php endif ?>
    <?= View::partial('partials/meeting-form', ['old' => $openForm === 'schedule' ? $old : [], 'errors' => $openForm === 'schedule' ? $errors : [], 'meeting' => null, 'hrUsers' => $hrUsers, 'deptUsers' => $deptUsers, 'currentHrId' => (int) \App\Support\Auth::id()]) ?>
    <button class="btn btn-primary btn-block" type="submit"><?= icon('calendar') ?>Jadwalkan &amp; kirim undangan</button>
  </form>
<?php endif ?>

<?php if ($finalVersion > 0): ?>
  <div class="card">
    <h3>Keputusan akhir <span class="muted small">(setelah pertemuan)</span></h3>
    <?php foreach (['hr' => 'HR', 'department' => $app['department_name']] as $role => $label): ?>
      <?php $fr = $finalReviews[$role] ?? null; ?>
      <div class="approval"><span class="avatar sm c<?= $role === 'hr' ? 1 : 2 ?>" aria-hidden="true"><?= $role === 'hr' ? 'HR' : e($app['department_code']) ?></span>
        <div><div class="strong"><?= e($label) ?></div><div class="small muted"><?= $fr && $fr['decision'] !== 'pending' ? e($fr['actor_name']) . ' · ' . e(fmt_dt($fr['decided_at'], true)) : 'Belum memutuskan' ?></div>
          <?php if ($fr && $fr['public_reason']): ?><div class="approval-note">“<?= e($fr['public_reason']) ?>”</div><?php endif ?></div>
        <?= badge($fr['decision'] ?? 'pending') ?></div>
    <?php endforeach ?>
  </div>
<?php endif ?>

<?php if ($canFinal): ?>
  <form class="card" method="post" action="/applications/<?= $id ?>/final-decision" id="finalForm" data-once novalidate>
    <?= csrf_field() ?><?= operation_field() ?>
    <input type="hidden" name="expected_version" value="<?= (int) $app['version'] ?>"><input type="hidden" name="phase_version" value="<?= (int) $finalVersion ?>">
    <h3>Keputusan akhir <?= $myRole === 'hr' ? 'HR' : e($app['department_name']) ?></h3>
    <p class="small muted">Dua persetujuan = lolos seleksi. Satu penolakan menghentikan lamaran. Kuota baru dipakai saat HR mengesahkan penempatan.</p>
    <div class="radio-cards mt-8" style="grid-template-columns:1fr" role="radiogroup" aria-label="Keputusan akhir">
      <label class="radio-card" style="padding:12px 14px"><input type="radio" name="decision" value="approved"<?= $fDecision === 'approved' ? ' checked' : '' ?>><strong><?= icon('checkCircle', 'ico-sm') ?> Terima — lolos seleksi</strong></label>
      <label class="radio-card" style="padding:12px 14px"><input type="radio" name="decision" value="rejected"<?= $fDecision === 'rejected' ? ' checked' : '' ?>><strong style="color:var(--color-danger)"><?= icon('xCircle', 'ico-sm') ?> Tolak</strong></label>
    </div>
    <?= field_error($fErr, 'decision') ?>
    <div class="field mt-16"><label for="fReason">Alasan untuk peserta <span class="muted small">(wajib bila menolak)</span></label><textarea class="input" id="fReason" name="public_reason" maxlength="2000"<?= invalid($fErr, 'public_reason') ?>><?= e((string) ($fOld['public_reason'] ?? '')) ?></textarea><?= field_error($fErr, 'public_reason') ?></div>
    <div class="field"><label for="fNote">Catatan internal <span class="muted small">(tidak terlihat peserta)</span></label><textarea class="input" id="fNote" name="internal_note" maxlength="2000" style="min-height:70px"><?= e((string) ($fOld['internal_note'] ?? '')) ?></textarea><?= field_error($fErr, 'internal_note') ?></div>
    <button class="btn btn-primary btn-block" type="submit">Simpan keputusan akhir</button>
  </form>
<?php endif ?>

<?php if ($st === 'final_approved'): ?>
  <div class="card">
    <h3>Penempatan</h3>
    <p class="small muted">Lolos seleksi. Kuota baru dipakai saat HR mengesahkan penempatan dengan periode final dan pembimbing.</p>
    <?php if ($isHr): ?><a class="btn btn-primary btn-block" href="/hr/placements?app=<?= $id ?>"><?= icon('shield') ?>Sahkan penempatan</a><?php endif ?>
  </div>
<?php elseif ($st === 'accepted' && $placement): ?>
  <div class="card">
    <h3>Penempatan</h3>
    <div class="kv"><span>Status</span><span><?= badge($placement['status']) ?></span></div>
    <div class="kv"><span>Periode</span><span><?= e(fmt_date($placement['start_date'], true)) ?> – <?= e(fmt_date($placement['end_date'], true)) ?></span></div>
    <div class="kv"><span>Pembimbing</span><span><?= e($placement['supervisor_name']) ?></span></div>
    <a class="btn btn-secondary btn-block mt-16" href="/placements/<?= (int) $placement['id'] ?>">Buka penempatan</a>
  </div>
<?php endif ?>

<?php if ($isHr && !in_array($st, ['accepted', 'rejected', 'withdrawn', 'draft'], true)): ?>
  <div class="card">
    <h3>Hentikan seleksi</h3>
    <p class="small muted">Penghentian administratif oleh HR dengan alasan tercatat. Keputusan berkas yang sudah ada tetap tersimpan.</p>
    <button class="btn btn-danger-ghost btn-block" type="button" data-modal="stopDlg"><?= icon('xCircle') ?>Hentikan seleksi</button>
  </div>
  <dialog class="modal" id="stopDlg" aria-labelledby="stT"<?= $openForm === 'stop' ? ' data-open' : '' ?>>
    <form method="post" action="/hr/applications/<?= $id ?>/reject-before-placement" data-once>
      <?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $app['version'] ?>">
      <div class="modal-head"><span class="m-ico red"><?= icon('alert') ?></span><div><h2 id="stT">Hentikan seleksi <?= e($app['participant_name']) ?>?</h2><p>Lamaran menjadi “Ditolak”. Pertemuan yang terjadwal ikut dibatalkan.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
      <div class="modal-body"><div class="field mb-0"><label for="stReason">Alasan untuk peserta <span class="req">*</span></label><textarea class="input" id="stReason" name="reason" maxlength="2000"<?= invalid($openForm === 'stop' ? $errors : [], 'reason') ?>><?= e($openForm === 'stop' ? (string) ($old['reason'] ?? '') : '') ?></textarea><?= field_error($openForm === 'stop' ? $errors : [], 'reason') ?></div></div>
      <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-danger">Hentikan seleksi</button></div>
    </form>
  </dialog>
<?php endif ?>
