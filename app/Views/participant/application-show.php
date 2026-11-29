<?php
/**
 * P-03 Detail lamaran milik peserta.
 * @var array $app @var ?array $snapshot @var array $profile @var array $requirements @var array $documents
 * @var array $history @var array $reviewLog @var array $reviews @var array $previous @var bool $canEdit @var bool $canWithdraw
 */

use App\Services\DatePeriodService;
use App\Support\View;

$id = (int) $app['id'];
$v = (int) $app['current_submission_version'];
$data = $snapshot ?? ['name' => $app['participant_name'], 'email' => $app['participant_email']] + $profile;
$reqLabel = [];
foreach ($requirements as $rq) {
    $reqLabel[(int) $rq['id']] = $rq['label'];
}
$older = array_values(array_filter($history, static fn ($h) => (int) $h['submission_version'] < $v && (int) $h['submission_version'] > 0));
$decided = array_values(array_filter($reviewLog, static fn ($r) => $r['decision'] !== 'pending'));
?>
<div class="page-head">
  <div>
    <ol class="crumbs"><li><a href="/participant/dashboard">Dashboard</a></li><li>Lamaran saya</li></ol>
    <h1>Lamaran <?= e($app['public_number']) ?></h1>
    <p><?= $app['submitted_at'] ? 'Dikirim ' . e(fmt_date(substr((string) $app['submitted_at'], 0, 10))) . ' · versi aktif <strong>' . $v . '</strong>' : 'Belum dikirim' ?></p>
  </div>
  <div class="actions">
    <?php if ($canEdit): ?>
      <a class="btn btn-primary" href="/participant/applications/<?= $id ?>/edit<?= $app['status'] === 'revision_requested' ? '?step=3' : '' ?>"><?= icon('edit') ?><?= $app['status'] === 'revision_requested' ? 'Perbaiki berkas' : 'Lanjutkan pengisian' ?></a>
    <?php endif ?>
    <?php if ($canWithdraw): ?>
      <button class="btn btn-danger-ghost" type="button" data-modal="withdrawDlg"><?= icon('xCircle') ?>Batalkan lamaran</button>
    <?php endif ?>
    <?php if (in_array($app['status'], ['rejected', 'withdrawn'], true)): ?>
      <a class="btn btn-primary" href="/participant/applications/new"><?= icon('plus') ?>Buat lamaran baru</a>
    <?php endif ?>
  </div>
</div>

<?php if ($app['status'] === 'rejected' && $app['public_rejection_reason']): ?>
  <div class="alert alert-error"><?= icon('xCircle') ?><p><strong>Lamaran tidak dapat dilanjutkan.</strong> Alasan: <?= e($app['public_rejection_reason']) ?></p></div>
<?php endif ?>

<div class="grid grid-main">
  <div class="card">
    <div class="tabs" role="tablist" aria-label="Detail lamaran">
      <button role="tab" id="t1" aria-controls="p1" aria-selected="true">Ringkasan</button>
      <button role="tab" id="t2" aria-controls="p2">Berkas <span class="count"><?= count($documents) ?></span></button>
      <button role="tab" id="t3" aria-controls="p3">Riwayat keputusan</button>
    </div>
    <div role="tabpanel" id="p1" aria-labelledby="t1">
      <h3>Data diri<?= $snapshot ? ' (snapshot saat dikirim)' : '' ?></h3>
      <dl class="dl">
        <dt>Nama lengkap</dt><dd><?= e($data['name'] ?? '') ?></dd>
        <dt>Email</dt><dd><?= e($data['email'] ?? '') ?></dd>
        <dt>No. HP</dt><dd><?= e(($data['phone'] ?? '') ?: '—') ?></dd>
        <dt>Kampus</dt><dd><?= e(($data['institution'] ?? '') ?: '—') ?></dd>
        <dt>Program studi</dt><dd><?= e(study_label($data['education_level'] ?? '', $data['study_program'] ?? '') ?: '—') ?></dd>
      </dl>
      <hr>
      <h3>Departemen &amp; periode</h3>
      <dl class="dl">
        <dt>Departemen tujuan</dt><dd><?= e($app['department_name']) ?></dd>
        <dt>Tanggal mulai usulan</dt><dd><?= e(fmt_date($app['proposed_start_date'])) ?></dd>
        <dt>Tanggal selesai usulan</dt><dd><?= e(fmt_date($app['proposed_end_date'])) ?></dd>
        <dt>Durasi terhitung</dt><dd><?= DatePeriodService::monthsBetween($app['proposed_start_date'], $app['proposed_end_date']) ?> bulan kalender ✓</dd>
        <?php if ($app['motivation']): ?><dt>Motivasi singkat</dt><dd style="font-weight:400"><?= e($app['motivation']) ?></dd><?php endif ?>
      </dl>
    </div>
    <div role="tabpanel" id="p2" aria-labelledby="t2" hidden>
      <p class="small muted">Berkas versi aktif. Berkas hanya dapat dibuka oleh kamu, HR, dan departemen tujuan.</p>
      <?php if (!$documents): ?><p class="muted">Belum ada berkas yang dikirim.</p><?php endif ?>
      <?php foreach ($documents as $rid => $doc): ?>
        <div class="file-row"><span class="f-ico">PDF</span><div class="f-body"><div class="f-name"><?= e($doc['original_name']) ?></div><div class="f-meta"><?= e($reqLabel[$rid] ?? 'Berkas') ?> · <?= e(file_size((int) $doc['size_bytes'])) ?> · <?= e(fmt_dt($doc['created_at'], true)) ?></div></div><a class="btn btn-ghost btn-sm" href="/files/<?= (int) $doc['file_id'] ?>/download"><?= icon('download', 'ico-sm') ?>Unduh</a></div>
      <?php endforeach ?>
      <?php if ($older): ?>
        <details class="mt-16"><summary class="small strong" style="cursor:pointer;color:var(--color-brand)">Riwayat berkas versi sebelumnya</summary>
          <?php foreach ($older as $h): ?>
            <div class="file-row mt-8 prev-version"><span class="f-ico">PDF</span><div class="f-body"><div class="f-name"><?= e($h['original_name']) ?></div><div class="f-meta"><?= e($reqLabel[(int) $h['requirement_id']] ?? 'Berkas') ?> · versi <?= (int) $h['submission_version'] ?></div></div><span class="badge badge-draft no-dot">Versi sebelumnya</span></div>
          <?php endforeach ?>
        </details>
      <?php endif ?>
    </div>
    <div role="tabpanel" id="p3" aria-labelledby="t3" hidden>
      <?php if (!$decided): ?>
        <div class="empty" style="padding:24px 8px"><div class="e-ico"><?= icon('hourglass', 'ico-lg') ?></div><h4>Belum ada keputusan</h4><p class="small">Keputusan HR dan departemen akan tampil di sini.</p></div>
      <?php else: ?>
        <div class="table-wrap"><table>
          <thead><tr><th>Waktu</th><th>Pihak</th><th>Fase</th><th>Versi</th><th>Keputusan</th></tr></thead>
          <tbody>
            <?php foreach ($decided as $rv): ?>
              <tr<?= (int) $rv['phase_version'] < $v ? ' class="prev-version"' : '' ?>><td class="nowrap"><?= e(fmt_dt($rv['decided_at'], true)) ?></td><td><?= $rv['reviewer_role'] === 'hr' ? 'HR' : e($app['department_name']) ?></td><td><?= $rv['phase'] === 'document' ? 'Berkas' : 'Akhir' ?></td><td>v<?= (int) $rv['phase_version'] ?></td><td><?= badge($rv['decision']) ?><?php if ($rv['public_reason'] && $rv['decision'] !== 'approved'): ?><span class="sub">“<?= e($rv['public_reason']) ?>”</span><?php endif ?></td></tr>
            <?php endforeach ?>
          </tbody>
        </table></div>
      <?php endif ?>
    </div>
  </div>

  <div class="stack">
    <div class="card">
      <div class="card-head"><h3>Status</h3><?= badge($app['status']) ?></div>
      <?php if ($v > 0): ?>
        <?= View::partial('partials/approvals', ['app' => $app, 'reviews' => $reviews, 'previous' => $previous]) ?>
      <?php else: ?>
        <p class="small muted mb-0">Lamaran belum dikirim. Lengkapi berkas lalu kirim agar dapat ditinjau.</p>
      <?php endif ?>
      <hr style="margin:12px 0">
      <h4>Keputusan akhir</h4>
      <p class="small muted mb-0">Diberikan HR dan departemen setelah pertemuan selesai.</p>
    </div>
  </div>
</div>

<?php if ($canWithdraw): ?>
<dialog class="modal" id="withdrawDlg" aria-labelledby="wdTitle">
  <form method="post" action="/participant/applications/<?= $id ?>/withdraw">
    <?= csrf_field() ?>
    <?= operation_field() ?>
    <input type="hidden" name="expected_version" value="<?= (int) $app['version'] ?>">
    <div class="modal-head"><span class="m-ico red"><?= icon('alert') ?></span><div><h2 id="wdTitle">Batalkan lamaran?</h2><p>Lamaran <?= e($app['public_number']) ?> akan dihentikan dan tidak dapat dilanjutkan. Kamu perlu membuat lamaran baru bila ingin mendaftar lagi.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body"><div class="field mb-0"><label for="wdReason">Alasan pembatalan <span class="req">*</span></label><textarea class="input" id="wdReason" name="reason" required minlength="10" maxlength="2000"></textarea><div class="help">10–2.000 karakter.</div></div></div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Kembali</button><button type="submit" class="btn btn-danger">Ya, batalkan lamaran</button></div>
  </form>
</dialog>
<?php endif ?>
