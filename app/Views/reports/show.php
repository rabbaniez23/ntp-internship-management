<?php
/**
 * P-09 / D-06 / H-08 Detail laporan.
 * @var array $a @var string $role @var bool $isOwner @var bool $isSupervisor @var array $display @var array $revisions
 * @var ?array $draft @var ?array $submitted @var array $comments @var array $weeks @var array $errors @var array $old @var ?string $openForm
 */
use App\Support\Auth;
use App\Support\View;

$id = (int) $a['id'];
$isFinal = $a['kind'] === 'final';
$label = $isFinal ? 'Laporan akhir' : 'Laporan minggu ke-' . (int) $a['week_index'];
$open = in_array($a['placement_status'], ['active', 'pending_completion'], true);
$editable = $isOwner && $open && in_array($a['status'], ['draft', 'revision_requested'], true) && $display['status'] !== 'not_due';
$back = match ($role) { 'hr' => '/hr/reports', 'department' => '/department/reports', default => $isFinal ? '/participant/dashboard' : '/participant/reports' };
$dErr = $openForm === 'draft' ? $errors : [];
$me = (int) Auth::id();
?>
<div class="page-head">
  <div>
    <ol class="crumbs"><li><a href="<?= e($back) ?>"><?= $role === 'hr' ? 'Monitoring laporan' : ($role === 'department' ? 'Laporan bimbingan' : 'Laporan') ?></a></li><li><?= e($a['participant_name']) ?> · <?= e($isFinal ? 'Laporan akhir' : 'Minggu ke-' . $a['week_index']) ?></li></ol>
    <h1><?= e($label) ?></h1>
    <p><?= e($a['participant_name']) ?> · <?= e(fmt_date($a['period_start'])) ?> – <?= e(fmt_date($a['period_end'])) ?><?= $a['due_at'] ? ' · tenggat ' . e(fmt_dt($a['due_at'], true)) : '' ?> · pembimbing <?= e($a['supervisor_name']) ?></p>
  </div>
  <div class="actions"><?= badge($display['status']) ?><?= $display['late'] ? badge('late') : '' ?><?= $display['overdue'] ? badge('late', 'Lewat tenggat') : '' ?></div>
</div>

<?php if ($a['status'] === 'revision_requested' && $isOwner): ?>
  <div class="alert alert-warning"><?= icon('edit') ?><p>Pembimbing meminta revisi. Perbaiki laporan lalu kirim ulang — kiriman sebelumnya tetap tersimpan.</p></div>
<?php elseif ($a['status'] === 'approved'): ?>
  <div class="alert alert-success"><?= icon('checkCircle') ?><p>Disetujui <?= e(fmt_dt($a['approved_at'], true)) ?>.</p></div>
<?php elseif ($display['status'] === 'not_due'): ?>
  <div class="alert alert-info"><?= icon('info') ?><p>Minggu ini belum dimulai. Laporan dapat diisi mulai <?= e(fmt_date($a['period_start'])) ?>.</p></div>
<?php elseif (!$open && $isOwner && $a['placement_status'] !== 'completed'): ?>
  <div class="alert alert-info"><?= icon('info') ?><p>Laporan dibuka setelah HR mengonfirmasi magangmu dimulai.</p></div>
<?php endif ?>

<div class="grid grid-main">
  <div class="stack">
    <?php if ($editable): ?>
      <form class="card" method="post" action="/reports/<?= $id ?>/draft" enctype="multipart/form-data" data-once novalidate>
        <?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $a['version'] ?>">
        <div class="card-head"><h2><?= $a['status'] === 'revision_requested' ? 'Kirim revisi' : 'Unggah laporan' ?></h2><?php if ($draft): ?><span class="badge badge-outline no-dot">Draf versi <?= (int) $draft['revision_number'] ?></span><?php endif ?></div>
        <?php if ($dErr): ?><div class="alert alert-error"><?= icon('alert') ?><p><?= e(implode(' ', array_values($dErr))) ?></p></div><?php endif ?>
        <?php if ($draft && $draft['file_id']): ?>
          <div class="file-row"><span class="f-ico">PDF</span><div class="f-body"><div class="f-name"><?= e((string) $draft['original_name']) ?></div><div class="f-meta"><?= e(file_size((int) $draft['size_bytes'])) ?> · disimpan <?= e(fmt_dt($draft['saved_at'], true)) ?></div></div><a class="btn btn-ghost btn-sm" href="/files/<?= (int) $draft['file_id'] ?>/download"><?= icon('download', 'ico-sm') ?>Unduh</a></div>
        <?php endif ?>
        <label class="dropzone mt-16" for="rf"><span class="dz-ico"><?= icon('upload') ?></span><span><strong><?= $draft && $draft['file_id'] ? 'Ganti file laporan' : 'Pilih file laporan' ?></strong><span class="small muted" style="display:block">PDF · maks. 10 MB</span></span>
          <input id="rf" type="file" name="file" accept="application/pdf,.pdf"<?= invalid($dErr, 'file') ?>></label>
        <?= field_error($dErr, 'file') ?>
        <div class="field mt-16"><label for="rs">Ringkasan kegiatan <span class="muted small">(opsional, maks. 2.000 karakter)</span></label><textarea class="input" id="rs" name="summary" maxlength="2000" placeholder="Apa yang kamu kerjakan dan pelajari minggu ini?"<?= invalid($dErr, 'summary') ?>><?= e((string) ($openForm === 'draft' ? ($old['summary'] ?? '') : ($draft['summary'] ?? ''))) ?></textarea><?= field_error($dErr, 'summary') ?></div>
        <div class="btn-row"><button class="btn btn-primary" type="submit" name="then" value="submit"><?= icon('send') ?>Kirim ke pembimbing</button><button class="btn btn-ghost" type="submit" name="then" value="draft">Simpan draf</button></div>
        <p class="xs subtle mt-8">Periode minggu terisi otomatis. Setelah dikirim, file tidak dapat diganti sampai pembimbing memberi hasil review.</p>
      </form>
    <?php endif ?>

    <div class="card">
      <div class="card-head"><h2>Kiriman</h2><?php if ($submitted): ?><span class="badge badge-outline no-dot">Versi <?= (int) $submitted['revision_number'] ?></span><?php endif ?></div>
      <?php $sent = array_values(array_filter($revisions, static fn ($rv) => $rv['submitted_at'] !== null)); ?>
      <?php if (!$sent): ?><p class="muted">Belum ada kiriman.</p><?php endif ?>
      <?php foreach ($sent as $i => $rv): ?>
        <div class="file-row<?= $i > 0 ? ' mt-8 prev-version' : '' ?>"><span class="f-ico">PDF</span>
          <div class="f-body"><div class="f-name"><?= e((string) $rv['original_name']) ?> <span class="muted small">· versi <?= (int) $rv['revision_number'] ?></span></div>
            <div class="f-meta">dikirim <?= e(fmt_dt($rv['submitted_at'], true)) ?><?= (int) $rv['is_first_submission_late'] === 1 ? ' · terlambat' : '' ?><?= $rv['review_decision'] ? ' · ' . e(status_label($rv['review_decision'])) . ' oleh ' . e((string) $rv['reviewer_name']) : '' ?></div></div>
          <?php if ($rv['file_id']): ?><a class="btn btn-ghost btn-sm" href="/files/<?= (int) $rv['file_id'] ?>/download"><?= icon('download', 'ico-sm') ?>Unduh</a><?php endif ?></div>
        <?php if ($i === 0 && $rv['summary']): ?><h3 class="mt-16">Ringkasan dari peserta</h3><p class="muted"><?= nl2br(e($rv['summary'])) ?></p><?php endif ?>
      <?php endforeach ?>
    </div>

    <div class="card">
      <h2>Diskusi</h2>
      <div class="thread mt-16">
        <?php if (!$comments): ?><p class="muted small">Belum ada komentar.</p><?php endif ?>
        <?php foreach ($comments as $c): ?>
          <div class="comment<?= (int) $c['author_user_id'] === $me ? ' me' : '' ?>"><?= avatar($c['author_name'], 'sm') ?><div class="bubble"><div class="c-meta"><strong><?= e($c['author_name']) ?></strong> · <?= e(fmt_dt($c['created_at'], true)) ?></div><?= nl2br(e($c['body'])) ?></div></div>
        <?php endforeach ?>
      </div>
      <?php if ($isOwner || $isSupervisor || $role === 'hr'): ?>
        <form method="post" action="/reports/<?= $id ?>/comments" class="mt-16" data-once>
          <?= csrf_field() ?><?= operation_field() ?>
          <div class="field"><label for="cb" class="sr-only">Komentar</label><textarea class="input" id="cb" name="body" maxlength="2000" style="min-height:70px" placeholder="Tulis komentar…"<?= invalid($openForm === 'comment' ? $errors : [], 'body') ?>></textarea><?= field_error($openForm === 'comment' ? $errors : [], 'body') ?></div>
          <button class="btn btn-secondary btn-sm" type="submit"><?= icon('message', 'ico-sm') ?>Kirim komentar</button>
        </form>
      <?php endif ?>
    </div>
  </div>

  <aside class="stack">
    <?php if ($isSupervisor && $a['status'] === 'submitted' && $open && $submitted): ?>
      <?php $rErr = $openForm === 'review' ? $errors : []; $dec = $old['decision'] ?? 'approved'; ?>
      <form class="card" method="post" action="/reports/<?= $id ?>/review" data-once novalidate>
        <?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $a['version'] ?>"><input type="hidden" name="submitted_revision_id" value="<?= (int) $submitted['id'] ?>">
        <h3>Keputusan review</h3>
        <p class="small muted">Menilai kiriman versi <?= (int) $submitted['revision_number'] ?>.</p>
        <div class="radio-cards mt-8" style="grid-template-columns:1fr 1fr" role="radiogroup" aria-label="Keputusan">
          <label class="radio-card" style="padding:12px 14px"><input type="radio" name="decision" value="approved"<?= $dec === 'approved' ? ' checked' : '' ?>><strong><?= icon('check', 'ico-sm') ?> Setujui</strong></label>
          <label class="radio-card" style="padding:12px 14px"><input type="radio" name="decision" value="revision_requested"<?= $dec === 'revision_requested' ? ' checked' : '' ?>><strong><?= icon('edit', 'ico-sm') ?> Minta revisi</strong></label>
        </div>
        <?= field_error($rErr, 'decision') ?>
        <div class="field mt-16"><label for="rr">Komentar untuk peserta <span class="muted small">(wajib bila minta revisi)</span></label><textarea class="input" id="rr" name="public_reason" maxlength="2000"<?= invalid($rErr, 'public_reason') ?>><?= e((string) ($old['public_reason'] ?? '')) ?></textarea><?= field_error($rErr, 'public_reason') ?></div>
        <button class="btn btn-primary btn-block" type="submit">Simpan keputusan</button>
      </form>
    <?php elseif ($role === 'department' && !$isSupervisor && $a['status'] === 'submitted'): ?>
      <div class="card"><h3>Review</h3><p class="small muted mb-0">Hanya pembimbing yang ditetapkan (<?= e($a['supervisor_name']) ?>) yang dapat menyetujui laporan ini.</p></div>
    <?php endif ?>

    <?php if ($isSupervisor && $a['status'] === 'approved' && $open): ?>
      <div class="card"><h3>Buka kembali</h3><p class="small muted">Gunakan bila isi laporan perlu diperbaiki. Persetujuan lama tetap tercatat.</p><button class="btn btn-ghost btn-block" type="button" data-modal="reopenDlg"><?= icon('refresh') ?>Buka kembali laporan</button></div>
      <dialog class="modal" id="reopenDlg" aria-labelledby="roT"<?= $openForm === 'reopen' ? ' data-open' : '' ?>>
        <form method="post" action="/reports/<?= $id ?>/reopen" data-once><?= csrf_field() ?><input type="hidden" name="expected_version" value="<?= (int) $a['version'] ?>">
          <div class="modal-head"><span class="m-ico"><?= icon('refresh') ?></span><div><h2 id="roT">Buka kembali laporan?</h2><p>Status menjadi “Perlu revisi” dan peserta dapat mengirim versi baru.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
          <div class="modal-body"><div class="field mb-0"><label for="roR">Alasan <span class="req">*</span></label><textarea class="input" id="roR" name="reason" maxlength="2000"<?= invalid($openForm === 'reopen' ? $errors : [], 'reason') ?>><?= e((string) ($old['reason'] ?? '')) ?></textarea><?= field_error($openForm === 'reopen' ? $errors : [], 'reason') ?></div></div>
          <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Buka kembali</button></div>
        </form>
      </dialog>
    <?php endif ?>

    <div class="card">
      <h3>Progres <?= e(explode(' ', $a['participant_name'])[0]) ?></h3>
      <?= View::partial('partials/week-grid', ['weeks' => $weeks, 'activeId' => $isFinal ? null : $id]) ?>
      <?php $ok = count(array_filter($weeks, static fn ($w) => $w['status'] === 'approved')); ?>
      <div class="kv mt-16"><span>Mingguan disetujui</span><span><?= $ok ?> / <?= count($weeks) ?></span></div>
      <div class="kv"><span>Periode</span><span><?= e(fmt_date($a['start_date'], true)) ?> – <?= e(fmt_date($a['end_date'], true)) ?></span></div>
      <?php if ($role !== 'participant'): ?><a class="btn btn-ghost btn-block mt-16" href="/placements/<?= (int) $a['placement_id'] ?>">Detail penempatan</a><?php endif ?>
    </div>
  </aside>
</div>
