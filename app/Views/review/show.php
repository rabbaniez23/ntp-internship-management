<?php
/**
 * H-03 / D-02 Detail kandidat untuk HR & departemen.
 * @var array $app @var array $snapshot @var array $requirements @var array $documents @var array $history
 * @var array $reviews @var array $previous @var array $notes @var array $timeline @var string $myRole
 * @var ?array $myReview @var bool $canDecide @var bool $onlyReject @var int $quotaYear @var ?array $deptQuota
 * @var ?array $annual @var array $errors @var array $old @var string $backUrl
 */

use App\Services\DatePeriodService;
use App\Support\View;

$id = (int) $app['id'];
$v = (int) $app['current_submission_version'];
$reqLabel = [];
foreach ($requirements as $rq) {
    $reqLabel[(int) $rq['id']] = $rq['label'];
}
$older = array_values(array_filter($history, static fn ($h) => (int) $h['submission_version'] < $v && (int) $h['submission_version'] > 0));
$decision = $old['decision'] ?? ($onlyReject ? 'rejected' : 'approved');
$whoMine = $myRole === 'hr' ? 'HR' : $app['department_name'];
?>
<div class="page-head">
  <div style="display:flex;gap:18px;align-items:center">
    <?= avatar($app['participant_name'], 'lg') ?>
    <div>
      <ol class="crumbs"><li><a href="<?= $myRole === 'hr' ? '/hr/dashboard' : '/department/dashboard' ?>">Dashboard</a></li><li><a href="<?= e($backUrl) ?>"><?= $myRole === 'hr' ? 'Lamaran' : 'Kandidat' ?></a></li><li><?= e($app['public_number']) ?></li></ol>
      <h1><?= e($app['participant_name']) ?></h1>
      <p><?= e($app['public_number']) ?> · <?= e($app['department_name']) ?> · dikirim <?= e(fmt_date(substr((string) $app['submitted_at'], 0, 10))) ?> · versi aktif <?= $v ?></p>
    </div>
  </div>
  <div class="actions"><?= badge($app['status']) ?><a class="btn btn-ghost" href="<?= e($backUrl) ?>"><?= icon('arrowLeft') ?>Kembali ke daftar</a></div>
</div>

<?php if ($app['status'] === 'rejected' && $app['public_rejection_reason']): ?>
  <div class="alert alert-error"><?= icon('xCircle') ?><p><strong>Lamaran ditolak.</strong> Alasan: <?= e($app['public_rejection_reason']) ?></p></div>
<?php elseif ($app['status'] === 'withdrawn'): ?>
  <div class="alert alert-warning"><?= icon('info') ?><p>Lamaran ini sudah dibatalkan oleh peserta.</p></div>
<?php elseif ($app['status'] === 'document_approved'): ?>
  <div class="alert alert-success"><?= icon('checkCircle') ?><p>Berkas versi <?= $v ?> disetujui HR dan departemen. Tahap berikutnya: <strong>pertemuan</strong>.</p></div>
<?php elseif ($app['status'] === 'meeting_scheduled'): ?>
  <div class="alert alert-info"><?= icon('calendar') ?><p>Pertemuan sudah dijadwalkan. Keputusan akhir dibuka setelah HR menandai pertemuan selesai.</p></div>
<?php elseif ($app['status'] === 'awaiting_final_decision'): ?>
  <div class="alert alert-info"><?= icon('hourglass') ?><p>Pertemuan selesai. Menunggu <strong>keputusan akhir</strong> HR dan departemen.</p></div>
<?php elseif ($app['status'] === 'final_approved'): ?>
  <div class="alert alert-success"><?= icon('checkCircle') ?><p><strong>Lolos seleksi.</strong> Menunggu HR mengesahkan penempatan sesuai kuota.</p></div>
<?php endif ?>

<div class="grid grid-main">
  <div class="card">
    <div class="tabs" role="tablist" aria-label="Detail kandidat">
      <button role="tab" id="t1" aria-controls="p1" aria-selected="true"><?= icon('file', 'ico-sm') ?>Berkas <span class="count"><?= count($documents) ?></span></button>
      <button role="tab" id="t2" aria-controls="p2"><?= icon('user', 'ico-sm') ?>Profil</button>
      <button role="tab" id="t3" aria-controls="p3"><?= icon('history', 'ico-sm') ?>Timeline</button>
      <button role="tab" id="t4" aria-controls="p4"><?= icon('lock', 'ico-sm') ?>Catatan internal <?php if ($notes): ?><span class="count"><?= count($notes) ?></span><?php endif ?></button>
    </div>

    <div role="tabpanel" id="p1" aria-labelledby="t1">
      <div class="alert alert-info"><?= icon('shield') ?><p>Berkas bersifat rahasia dan hanya dapat dibuka oleh HR serta departemen terkait. Jangan mengunduh ke perangkat umum.</p></div>
      <h3>Berkas versi aktif (v<?= $v ?>)</h3>
      <?php foreach ($documents as $rid => $doc): ?>
        <div class="file-row"><span class="f-ico">PDF</span><div class="f-body"><div class="f-name"><?= e($doc['original_name']) ?></div><div class="f-meta"><?= e($reqLabel[$rid] ?? 'Berkas') ?> · <?= e(file_size((int) $doc['size_bytes'])) ?> · <?= e(fmt_dt($doc['created_at'], true)) ?></div></div><a class="btn btn-ghost btn-sm" href="/files/<?= (int) $doc['file_id'] ?>/download"><?= icon('download', 'ico-sm') ?>Unduh</a></div>
      <?php endforeach ?>
      <?php if ($older): ?>
        <details class="mt-16"><summary class="small strong" style="cursor:pointer;color:var(--color-brand)">Berkas versi sebelumnya (<?= count($older) ?>)</summary>
          <?php foreach ($older as $h): ?>
            <div class="file-row mt-8 prev-version"><span class="f-ico">PDF</span><div class="f-body"><div class="f-name"><?= e($h['original_name']) ?></div><div class="f-meta"><?= e($reqLabel[(int) $h['requirement_id']] ?? 'Berkas') ?> · versi <?= (int) $h['submission_version'] ?></div></div><a class="btn btn-ghost btn-sm" href="/files/<?= (int) $h['file_id'] ?>/download" aria-label="Unduh versi <?= (int) $h['submission_version'] ?>"><?= icon('download', 'ico-sm') ?></a></div>
          <?php endforeach ?>
        </details>
      <?php endif ?>
    </div>

    <div role="tabpanel" id="p2" aria-labelledby="t2" hidden>
      <div class="grid grid-2">
        <div><h3>Data diri (snapshot v<?= $v ?>)</h3><dl class="dl">
          <dt>Email</dt><dd><?= e($snapshot['email'] ?? $app['participant_email']) ?></dd>
          <dt>No. HP</dt><dd><?= e($snapshot['phone'] ?? '—') ?></dd>
          <dt>Kampus</dt><dd><?= e($snapshot['institution'] ?? '—') ?></dd>
          <dt>Program studi</dt><dd><?= e(study_label($snapshot['education_level'] ?? '', $snapshot['study_program'] ?? '') ?: '—') ?></dd>
        </dl></div>
        <div><h3>Pengajuan</h3><dl class="dl">
          <dt>Departemen</dt><dd><?= e($app['department_name']) ?></dd>
          <dt>Periode usulan</dt><dd><?= e(fmt_date($app['proposed_start_date'], true)) ?> – <?= e(fmt_date($app['proposed_end_date'], true)) ?></dd>
          <dt>Durasi</dt><dd><?= DatePeriodService::monthsBetween($app['proposed_start_date'], $app['proposed_end_date']) ?> bulan kalender ✓</dd>
          <dt>Tahun kuota</dt><dd><?= (int) $quotaYear ?></dd>
        </dl></div>
      </div>
      <?php if ($app['motivation']): ?><hr><h3>Motivasi</h3><p class="muted"><?= e($app['motivation']) ?></p><?php endif ?>
    </div>

    <div role="tabpanel" id="p3" aria-labelledby="t3" hidden>
      <?= View::partial('partials/timeline', ['items' => $timeline]) ?>
    </div>

    <div role="tabpanel" id="p4" aria-labelledby="t4" hidden>
      <div class="alert alert-warning"><?= icon('lock') ?><p>Catatan internal <strong>tidak terlihat oleh peserta</strong> dan tidak masuk ekspor CSV secara default.</p></div>
      <?php if (!$notes): ?>
        <p class="muted">Belum ada catatan internal. Catatan dapat ditambahkan saat memberi keputusan berkas.</p>
      <?php endif ?>
      <div class="thread">
        <?php foreach ($notes as $n): ?>
          <div class="comment"><?= avatar((string) $n['actor_name'], 'sm') ?><div class="bubble"><div class="c-meta"><strong><?= e($n['actor_name']) ?></strong> · <?= $n['reviewer_role'] === 'hr' ? 'HR' : e($app['department_name']) ?> · v<?= (int) $n['phase_version'] ?> · <?= e(fmt_dt($n['decided_at'], true)) ?></div><?= e($n['internal_note']) ?></div></div>
        <?php endforeach ?>
      </div>
    </div>
  </div>

  <aside class="stack">
    <div class="card"><?= View::partial('partials/approvals', ['app' => $app, 'reviews' => $reviews, 'previous' => $previous]) ?></div>
    <?= View::partial('review/selection', get_defined_vars()) ?>

    <?php if ($canDecide): ?>
      <form class="card" method="post" action="/applications/<?= $id ?>/document-decision" id="decForm" novalidate>
        <?= csrf_field() ?>
        <?= operation_field() ?>
        <input type="hidden" name="expected_version" value="<?= (int) $app['version'] ?>">
        <input type="hidden" name="phase_version" value="<?= $v ?>">
        <h3>Keputusan <?= e($whoMine) ?></h3>
        <?php if ($onlyReject): ?>
          <p class="small muted">Pihak lain sudah meminta revisi. Menunggu peserta mengirim berkas versi baru — saat ini kamu hanya dapat menolak lamaran bila memang tidak dapat dilanjutkan.</p>
        <?php else: ?>
          <p class="small muted">Satu penolakan menghentikan lamaran. Revisi dan penolakan wajib menyertakan alasan yang terlihat peserta.</p>
        <?php endif ?>
        <div class="radio-cards mt-8" style="grid-template-columns:1fr" role="radiogroup" aria-label="Keputusan">
          <?php if (!$onlyReject): ?>
            <label class="radio-card" style="padding:12px 14px"><input type="radio" name="decision" value="approved"<?= $decision === 'approved' ? ' checked' : '' ?>><strong><?= icon('checkCircle', 'ico-sm') ?> Setujui berkas</strong></label>
            <label class="radio-card" style="padding:12px 14px"><input type="radio" name="decision" value="revision_requested"<?= $decision === 'revision_requested' ? ' checked' : '' ?>><strong><?= icon('edit', 'ico-sm') ?> Minta revisi</strong></label>
          <?php endif ?>
          <label class="radio-card" style="padding:12px 14px"><input type="radio" name="decision" value="rejected"<?= $decision === 'rejected' ? ' checked' : '' ?>><strong style="color:var(--color-danger)"><?= icon('xCircle', 'ico-sm') ?> Tolak lamaran</strong></label>
        </div>
        <?= field_error($errors, 'decision') ?>
        <div class="field mt-16"><label for="reason">Alasan <span class="muted small" id="reasonHint"><?= $decision === 'approved' ? '(opsional)' : '<span class="req">* wajib</span>' ?></span></label><textarea class="input" id="reason" name="public_reason" maxlength="2000"<?= invalid($errors, 'public_reason') ?>><?= e($old['public_reason'] ?? '') ?></textarea><div class="help">Terlihat oleh peserta. 10–2.000 karakter untuk revisi/penolakan.</div><?= field_error($errors, 'public_reason') ?></div>
        <div class="field"><label for="internal">Catatan internal <span class="muted small">(tidak terlihat peserta)</span></label><textarea class="input" id="internal" name="internal_note" maxlength="2000" style="min-height:70px"<?= invalid($errors, 'internal_note') ?>><?= e($old['internal_note'] ?? '') ?></textarea><?= field_error($errors, 'internal_note') ?></div>
        <button class="btn btn-block <?= $decision === 'rejected' ? 'btn-danger' : 'btn-primary' ?>" type="submit" id="decBtn"><?= ['approved' => 'Setujui berkas', 'revision_requested' => 'Kirim permintaan revisi', 'rejected' => 'Tolak lamaran'][$decision] ?? 'Simpan keputusan' ?></button>
      </form>
    <?php elseif ($myReview && $myReview['decision'] !== 'pending'): ?>
      <div class="card">
        <h3>Keputusan <?= e($whoMine) ?></h3>
        <p class="small mb-0"><?= badge($myReview['decision']) ?> <span class="muted">oleh <?= e($myReview['actor_name']) ?> · <?= e(fmt_dt($myReview['decided_at'], true)) ?></span></p>
        <?php if ($myReview['public_reason']): ?><div class="approval-note">“<?= e($myReview['public_reason']) ?>”</div><?php endif ?>
      </div>
    <?php endif ?>

    <div class="card">
      <h3>Ringkasan kuota <?= (int) $quotaYear ?></h3>
      <?php if ($deptQuota): ?>
        <div class="kv"><span>Kuota <?= e($app['department_name']) ?></span><span><?= (int) $deptQuota['used_count'] ?> / <?= (int) $deptQuota['capacity'] ?></span></div>
      <?php endif ?>
      <?php if ($annual): ?>
        <div class="kv"><span>Kuota global</span><span><?= (int) $annual['used_count'] ?> / <?= (int) $annual['capacity'] ?></span></div>
      <?php endif ?>
      <?php if (!$deptQuota && !$annual): ?><p class="small muted">Kuota tahun <?= (int) $quotaYear ?> belum diatur HR.</p><?php endif ?>
      <p class="xs subtle mt-8">Kuota belum dipakai sampai penempatan disahkan HR.</p>
    </div>
  </aside>
</div>

<?php if ($canDecide): ?>
<dialog class="modal" id="rejDlg" aria-labelledby="rjT">
  <div class="modal-head"><span class="m-ico red"><?= icon('alert') ?></span><div><h2 id="rjT">Tolak lamaran <?= e($app['participant_name']) ?>?</h2><p>Penolakan bersifat final dan menghentikan lamaran <?= e($app['public_number']) ?>.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
  <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="button" class="btn btn-danger" id="rejConfirm">Ya, tolak lamaran</button></div>
</dialog>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  (function () {
    var form = document.getElementById('decForm'), btn = document.getElementById('decBtn'), hint = document.getElementById('reasonHint');
    var labels = { approved: 'Setujui berkas', revision_requested: 'Kirim permintaan revisi', rejected: 'Tolak lamaran' };
    form.querySelectorAll('input[name=decision]').forEach(function (r) {
      r.addEventListener('change', function () {
        hint.innerHTML = r.value === 'approved' ? '(opsional)' : '<span class="req">* wajib</span>';
        btn.textContent = labels[r.value];
        btn.className = 'btn btn-block ' + (r.value === 'rejected' ? 'btn-danger' : 'btn-primary');
      });
    });
    var confirmed = false, dlg = document.getElementById('rejDlg');
    form.addEventListener('submit', function (e) {
      var v = form.querySelector('input[name=decision]:checked');
      if (v && v.value === 'rejected' && !confirmed && dlg.showModal) { e.preventDefault(); dlg.showModal(); return; }
      setTimeout(function () { btn.disabled = true; }, 0);
    });
    document.getElementById('rejConfirm').addEventListener('click', function () { confirmed = true; dlg.close(); form.requestSubmit ? form.requestSubmit() : form.submit(); });
  })();
</script>
<?php View::end() ?>
<?php endif ?>
