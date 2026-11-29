<?php
/**
 * Panel perubahan periode (BR-28) untuk peserta, HR, dan departemen.
 * @var array $p @var ?array $change @var array $approvals @var array $changes @var ?string $myRole @var string $role
 * @var array $errors @var array $old @var ?string $openForm
 */
$canRequest = in_array($p['status'], ['pending_confirmation', 'scheduled', 'active', 'pending_completion'], true) && $change === null;
$started = $p['actual_started_at'] !== null;
$labels = ['participant' => 'Peserta', 'hr' => 'HR', 'department' => 'Departemen'];
$mine = $change && $myRole ? ($approvals[$myRole] ?? null) : null;
$cOld = $openForm === 'change' ? $old : [];
$cErr = $openForm === 'change' ? $errors : [];
?>
<div class="card">
  <h3>Perubahan periode</h3>
  <?php if ($change): ?>
    <p class="small muted">Diajukan <?= e($change['requester_name'] ?? '') ?> · <?= e(fmt_dt($change['created_at'], true)) ?></p>
    <div class="kv"><span>Periode lama</span><span><?= e(fmt_date($change['previous_start_date'], true)) ?> – <?= e(fmt_date($change['previous_end_date'], true)) ?></span></div>
    <div class="kv"><span>Periode baru</span><span class="strong"><?= e(fmt_date($change['proposed_start_date'], true)) ?> – <?= e(fmt_date($change['proposed_end_date'], true)) ?></span></div>
    <div class="approval-note">“<?= e($change['reason']) ?>”</div>
    <ul class="list mt-8">
      <?php foreach ($labels as $r => $label): ?>
        <?php $a = $approvals[$r] ?? null; ?>
        <li><span><?= e($label) ?><?php if ($a && $a['actor_name']): ?> <span class="muted small">· <?= e($a['actor_name']) ?></span><?php endif ?></span><?= badge($a['decision'] ?? 'pending') ?></li>
      <?php endforeach ?>
    </ul>
    <?php if ($change['status'] === 'pending' && $mine && $mine['decision'] === 'pending'): ?>
      <form method="post" action="/change-requests/<?= (int) $change['id'] ?>/decision" class="mt-16" data-once>
        <?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $change['version'] ?>">
        <div class="field"><label for="cdReason">Catatan <span class="muted small">(wajib bila menolak)</span></label><input class="input" id="cdReason" name="reason" maxlength="2000" value="<?= e($openForm === 'decide' ? (string) ($old['reason'] ?? '') : '') ?>"<?= invalid($openForm === 'decide' ? $errors : [], 'reason') ?>><?= field_error($openForm === 'decide' ? $errors : [], 'reason') ?></div>
        <div class="btn-row"><button class="btn btn-primary btn-sm" name="decision" value="approved" type="submit">Setujui</button><button class="btn btn-danger-ghost btn-sm" name="decision" value="rejected" type="submit">Tolak</button></div>
      </form>
    <?php endif ?>
    <?php if ($change['status'] === 'approved' && $role === 'hr'): ?>
      <form method="post" action="/hr/change-requests/<?= (int) $change['id'] ?>/apply" class="mt-16" data-once>
        <?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $change['version'] ?>">
        <p class="small">Semua pihak setuju. Menerapkan periode baru juga menyesuaikan jadwal laporan<?= substr($change['proposed_start_date'], 0, 4) !== (string) $p['quota_year'] ? ' dan memindahkan jatah kuota ke tahun ' . e(substr($change['proposed_start_date'], 0, 4)) : '' ?>.</p>
        <button class="btn btn-primary btn-block" type="submit">Terapkan periode baru</button>
      </form>
    <?php endif ?>
    <?php if ($role === 'hr' || (int) $change['requested_by'] === (int) \App\Support\Auth::id()): ?>
      <form method="post" action="/change-requests/<?= (int) $change['id'] ?>/cancel" class="mt-8" data-once>
        <?= csrf_field() ?><input type="hidden" name="expected_version" value="<?= (int) $change['version'] ?>">
        <button class="btn btn-link btn-sm" type="submit">Batalkan permintaan</button>
      </form>
    <?php endif ?>
  <?php else: ?>
    <p class="small muted"><?= $started ? 'Magang sudah dimulai: hanya tanggal selesai yang dapat diubah.' : 'Perubahan periode perlu disetujui peserta, HR, dan departemen.' ?> Durasi tetap minimal 3 bulan kalender.</p>
    <?php if ($canRequest): ?>
      <button class="btn btn-ghost btn-block" type="button" data-modal="changeDlg"><?= icon('edit') ?>Ajukan perubahan periode</button>
    <?php endif ?>
  <?php endif ?>
  <?php $past = array_filter($changes, static fn ($c) => !in_array($c['status'], ['pending', 'approved'], true)); ?>
  <?php if ($past): ?>
    <details class="mt-16"><summary class="small strong" style="cursor:pointer;color:var(--color-brand)">Riwayat permintaan (<?= count($past) ?>)</summary>
      <ul class="list">
        <?php foreach ($past as $c): ?><li><span class="small"><?= e(fmt_date($c['proposed_start_date'], true)) ?> – <?= e(fmt_date($c['proposed_end_date'], true)) ?></span><?= badge($c['status'] === 'applied' ? 'completed' : $c['status']) ?></li><?php endforeach ?>
      </ul>
    </details>
  <?php endif ?>
</div>

<?php if ($canRequest): ?>
<dialog class="modal" id="changeDlg" aria-labelledby="chT"<?= $openForm === 'change' ? ' data-open' : '' ?>>
  <form method="post" action="/placements/<?= (int) $p['id'] ?>/change-requests" data-once>
    <?= csrf_field() ?><input type="hidden" name="expected_version" value="<?= (int) $p['version'] ?>">
    <div class="modal-head"><span class="m-ico"><?= icon('calendar') ?></span><div><h2 id="chT">Ajukan perubahan periode</h2><p>Perubahan berlaku setelah peserta, HR, dan departemen menyetujui, lalu HR menerapkannya.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="form-grid">
        <div class="field"><label for="chS">Tanggal mulai baru</label><input class="input" type="date" id="chS" name="proposed_start_date" value="<?= e((string) ($cOld['proposed_start_date'] ?? $p['start_date'])) ?>"<?= $started ? ' readonly' : '' ?><?= invalid($cErr, 'proposed_start_date') ?>><?= field_error($cErr, 'proposed_start_date') ?><?= field_error($cErr, 'start_date') ?></div>
        <div class="field"><label for="chE">Tanggal selesai baru</label><input class="input" type="date" id="chE" name="proposed_end_date" value="<?= e((string) ($cOld['proposed_end_date'] ?? $p['end_date'])) ?>"<?= invalid($cErr, 'proposed_end_date') ?>><?= field_error($cErr, 'proposed_end_date') ?><?= field_error($cErr, 'end_date') ?></div>
      </div>
      <div class="field mb-0"><label for="chR">Alasan <span class="req">*</span></label><textarea class="input" id="chR" name="reason" maxlength="2000"<?= invalid($cErr, 'reason') ?>><?= e((string) ($cOld['reason'] ?? '')) ?></textarea><?= field_error($cErr, 'reason') ?></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Kirim permintaan</button></div>
  </form>
</dialog>
<?php endif ?>
