<?php
/**
 * Detail penempatan untuk HR & departemen.
 * @var array $p @var string $role @var ?string $myRole @var ?array $change @var array $approvals @var array $changes
 * @var array $check @var array $reports @var string $today @var array $supervisors @var array $history
 * @var array $errors @var array $old @var ?string $openForm
 */
use App\Support\View;

$id = (int) $p['id'];
$isHr = $role === 'hr';
$st = $p['status'];
$open = static fn (string $f) => $openForm === $f ? ' data-open' : '';
$err = static fn (string $f) => $openForm === $f ? $errors : [];
$o = static fn (string $f, string $k, string $d = '') => e($openForm === $f ? (string) ($old[$k] ?? $d) : $d);
$back = $isHr ? '/hr/placements?tab=list' : '/department/participants';
$end = $p['effective_end_date'] ?? $p['end_date'];
?>
<div class="page-head">
  <div style="display:flex;gap:18px;align-items:center">
    <?= avatar($p['participant_name'], 'lg') ?>
    <div>
      <ol class="crumbs"><li><a href="<?= e($back) ?>"><?= $isHr ? 'Penempatan' : 'Peserta departemen' ?></a></li><li><?= e($p['public_number']) ?></li></ol>
      <h1><?= e($p['participant_name']) ?></h1>
      <p><?= e($p['department_name']) ?> · pembimbing <?= e($p['supervisor_name']) ?> · tahun kuota <?= (int) $p['quota_year'] ?></p>
    </div>
  </div>
  <div class="actions"><?= badge($st) ?><a class="btn btn-ghost" href="<?= e($back) ?>"><?= icon('arrowLeft') ?>Kembali</a></div>
</div>

<?php if ($st === 'pending_confirmation'): ?>
  <div class="alert alert-warning"><?= icon('hourglass') ?><p>Menunggu peserta mengonfirmasi penempatan. Jatah kuota sudah terpakai sejak disahkan.</p></div>
<?php elseif ($st === 'scheduled' && $today >= $p['start_date']): ?>
  <div class="alert alert-warning"><?= icon('info') ?><p>Tanggal mulai sudah tiba. <?= $isHr ? 'Konfirmasi bahwa peserta benar-benar mulai magang.' : 'HR akan mengonfirmasi hari pertama peserta.' ?></p></div>
<?php elseif ($st === 'pending_completion'): ?>
  <div class="alert alert-info"><?= icon('flag') ?><p>Periode magang berakhir. Penyelesaian dapat dilakukan setelah semua laporan disetujui.</p></div>
<?php elseif (in_array($st, ['cancelled', 'terminated'], true) && $p['closure_reason']): ?>
  <div class="alert alert-error"><?= icon('xCircle') ?><p><strong><?= $st === 'cancelled' ? 'Dibatalkan' : 'Dihentikan' ?>.</strong> <?= e($p['closure_reason']) ?></p></div>
<?php endif ?>

<div class="grid grid-main">
  <div class="stack">
    <div class="card">
      <h2>Detail penempatan</h2>
      <dl class="dl mt-16">
        <dt>Periode</dt><dd><?= e(fmt_date($p['start_date'])) ?> – <?= e(fmt_date($p['end_date'])) ?><?= $p['effective_end_date'] ? ' (berhenti ' . e(fmt_date($p['effective_end_date'])) . ')' : '' ?></dd>
        <dt>Usulan peserta</dt><dd><?= e(fmt_date($p['proposed_start_date'], true)) ?> – <?= e(fmt_date($p['proposed_end_date'], true)) ?></dd>
        <dt>Departemen</dt><dd><?= e($p['department_name']) ?></dd>
        <dt>Pembimbing</dt><dd><?= e($p['supervisor_name']) ?></dd>
        <dt>Disahkan</dt><dd><?= e(fmt_dt($p['accepted_at'], true)) ?></dd>
        <dt>Konfirmasi peserta</dt><dd><?= $p['participant_confirmed_at'] ? e(fmt_dt($p['participant_confirmed_at'], true)) : '—' ?></dd>
        <dt>Mulai aktual</dt><dd><?= $p['actual_started_at'] ? e(fmt_date(\App\Support\Clock::toLocal($p['actual_started_at'])->format('Y-m-d'))) : '—' ?></dd>
        <?php if ($p['completed_at']): ?><dt>Selesai</dt><dd><?= e(fmt_dt($p['completed_at'], true)) ?></dd><?php endif ?>
      </dl>
      <hr>
      <h3>Syarat penyelesaian</h3>
      <ul class="checklist">
        <?php foreach ($check['items'] as [$label, $ok, $detail]): ?>
          <li><?= icon($ok ? 'checkCircle' : 'clock', $ok ? 'ok' : 'wait') ?><?= e($label) ?> <span class="muted small">(<?= e($detail) ?>)</span></li>
        <?php endforeach ?>
      </ul>
      <a class="btn btn-ghost mt-16" href="<?= $isHr ? '/hr/reports?placement_id=' . $id : '/department/reports?placement_id=' . $id ?>"><?= icon('clipboard') ?>Lihat laporan (<?= (int) $reports['ok'] ?>/<?= (int) $reports['n'] ?> disetujui)</a>
    </div>

    <div class="card">
      <h3>Riwayat</h3>
      <ol class="timeline mt-16">
        <?php foreach (array_reverse($history) as $h): ?>
          <li class="done"><span class="pt"><?= icon('check') ?></span><div class="t"><?= e(match ($h['event_type']) {
              'placement.accepted' => 'Penempatan disahkan', 'placement.confirmed' => 'Dikonfirmasi peserta', 'placement.started' => 'Mulai magang dikonfirmasi',
              'placement.cancelled' => 'Dibatalkan', 'placement.terminated' => 'Dihentikan', 'placement.completed' => 'Selesai', 'placement.reopened' => 'Dibuka kembali',
              'placement.supervisor_changed' => 'Pembimbing diganti', 'placement.change_requested' => 'Perubahan periode diajukan', 'placement.change_decision' => 'Keputusan perubahan periode',
              'placement.change_applied' => 'Periode baru diterapkan', 'placement.change_cancelled' => 'Permintaan perubahan dibatalkan', 'placement.cancellation_requested' => 'Peserta meminta pembatalan',
              'placement.period_ended' => 'Periode berakhir', default => $h['event_type'] }) ?></div>
            <div class="d"><?= e(fmt_dt($h['created_at'], true)) ?><?= $h['actor_name'] ? ' · ' . e($h['actor_name']) : '' ?></div>
            <?php if ($h['reason']): ?><div class="quote">“<?= e($h['reason']) ?>”</div><?php endif ?></li>
        <?php endforeach ?>
      </ol>
    </div>
  </div>

  <aside class="stack">
    <?php if ($isHr): ?>
      <div class="card">
        <h3>Tindakan HR</h3>
        <div class="stack" style="gap:8px">
          <?php if ($st === 'scheduled'): ?><button class="btn btn-primary btn-block" type="button" data-modal="startDlg"><?= icon('play') ?>Konfirmasi mulai magang</button><?php endif ?>
          <?php if ($st === 'pending_completion'): ?>
            <form method="post" action="/hr/placements/<?= $id ?>/complete" data-once><?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $p['version'] ?>">
              <button class="btn btn-primary btn-block" type="submit"<?= $check['ok'] ? '' : ' disabled' ?>><?= icon('award') ?>Nyatakan selesai</button></form>
            <?php if (!$check['ok']): ?><p class="xs subtle mb-0">Tersedia setelah semua syarat penyelesaian terpenuhi.</p><?php endif ?>
          <?php endif ?>
          <?php if ($st === 'completed'): ?><button class="btn btn-ghost btn-block" type="button" data-modal="reopenDlg"><?= icon('refresh') ?>Buka kembali untuk koreksi</button><?php endif ?>
          <?php if (in_array($st, ['pending_confirmation', 'scheduled', 'active', 'pending_completion'], true)): ?><button class="btn btn-secondary btn-block" type="button" data-modal="supDlg"><?= icon('user') ?>Ganti pembimbing</button><?php endif ?>
          <?php if (in_array($st, ['pending_confirmation', 'scheduled'], true)): ?><button class="btn btn-danger-ghost btn-block" type="button" data-modal="cancelDlg">Batalkan penempatan</button><?php endif ?>
          <?php if (in_array($st, ['active', 'pending_completion'], true)): ?><button class="btn btn-danger-ghost btn-block" type="button" data-modal="termDlg">Hentikan magang</button><?php endif ?>
          <?php if (in_array($st, ['completed', 'cancelled', 'terminated'], true)): ?><p class="small muted mb-0">Penempatan sudah berakhir.</p><?php endif ?>
        </div>
      </div>
    <?php endif ?>
    <?= View::partial('partials/change-request', get_defined_vars()) ?>
    <div class="card">
      <h3>Lamaran</h3>
      <div class="kv"><span>Nomor</span><span><?= e($p['public_number']) ?></span></div>
      <div class="kv"><span>Email</span><span><?= e($p['participant_email']) ?></span></div>
      <a class="btn btn-ghost btn-block mt-16" href="/applications/<?= (int) $p['application_id'] ?>">Buka detail lamaran</a>
    </div>
  </aside>
</div>

<?php if ($isHr): ?>
<dialog class="modal" id="startDlg" aria-labelledby="sT"<?= $open('start') ?>>
  <form method="post" action="/hr/placements/<?= $id ?>/start" data-once>
    <?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $p['version'] ?>">
    <div class="modal-head"><span class="m-ico"><?= icon('play') ?></span><div><h2 id="sT">Konfirmasi mulai magang</h2><p>Isi tanggal peserta benar-benar hadir pertama kali. Tanggal rencana tidak dianggap bukti mulai.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="field"><label for="sD">Tanggal mulai aktual <span class="req">*</span></label><input class="input" type="date" id="sD" name="actual_start_date" max="<?= e($today) ?>" min="<?= e($p['start_date']) ?>" value="<?= $o('start', 'actual_start_date', min($today, $p['end_date'])) ?>"<?= invalid($err('start'), 'actual_start_date') ?>><?= field_error($err('start'), 'actual_start_date') ?></div>
      <div class="field mb-0"><label for="sR">Alasan <span class="muted small">(wajib bila tanggal mundur)</span></label><input class="input" id="sR" name="reason" maxlength="2000" value="<?= $o('start', 'reason') ?>"<?= invalid($err('start'), 'reason') ?>><?= field_error($err('start'), 'reason') ?></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Konfirmasi mulai</button></div>
  </form>
</dialog>
<dialog class="modal" id="cancelDlg" aria-labelledby="cT"<?= $open('cancel') ?>>
  <form method="post" action="/hr/placements/<?= $id ?>/cancel" data-once>
    <?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $p['version'] ?>">
    <div class="modal-head"><span class="m-ico red"><?= icon('alert') ?></span><div><h2 id="cT">Batalkan penempatan?</h2><p>Hanya sebelum magang dimulai. Jatah kuota <?= (int) $p['quota_year'] ?> dikembalikan dan peserta boleh mengajukan ulang.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="field"><label for="cR">Alasan <span class="req">*</span></label><textarea class="input" id="cR" name="reason" maxlength="2000"<?= invalid($err('cancel'), 'reason') ?>><?= $o('cancel', 'reason') ?></textarea><?= field_error($err('cancel'), 'reason') ?></div>
      <?php if ($today >= $p['start_date']): ?>
        <label class="check small"><input type="checkbox" name="confirm_never_started" value="1">Saya memastikan peserta tidak pernah mulai magang.</label><?= field_error($err('cancel'), 'confirm_never_started') ?>
      <?php endif ?>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Kembali</button><button type="submit" class="btn btn-danger">Batalkan penempatan</button></div>
  </form>
</dialog>
<dialog class="modal" id="termDlg" aria-labelledby="tT"<?= $open('terminate') ?>>
  <form method="post" action="/hr/placements/<?= $id ?>/terminate" data-once>
    <?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $p['version'] ?>">
    <div class="modal-head"><span class="m-ico red"><?= icon('alert') ?></span><div><h2 id="tT">Hentikan magang?</h2><p>Status menjadi “Dihentikan”. Jatah kuota tetap terpakai karena peserta sudah mulai.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="field"><label for="tD">Tanggal berhenti efektif <span class="req">*</span></label><input class="input" type="date" id="tD" name="effective_end_date" value="<?= $o('terminate', 'effective_end_date', min($today, $p['end_date'])) ?>"<?= invalid($err('terminate'), 'effective_end_date') ?>><?= field_error($err('terminate'), 'effective_end_date') ?></div>
      <div class="field mb-0"><label for="tR">Alasan <span class="req">*</span></label><textarea class="input" id="tR" name="reason" maxlength="2000"<?= invalid($err('terminate'), 'reason') ?>><?= $o('terminate', 'reason') ?></textarea><?= field_error($err('terminate'), 'reason') ?></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-danger">Hentikan magang</button></div>
  </form>
</dialog>
<dialog class="modal" id="supDlg" aria-labelledby="spT"<?= $open('supervisor') ?>>
  <form method="post" action="/hr/placements/<?= $id ?>/supervisor" data-once>
    <?= csrf_field() ?><input type="hidden" name="expected_version" value="<?= (int) $p['version'] ?>">
    <div class="modal-head"><span class="m-ico"><?= icon('user') ?></span><div><h2 id="spT">Ganti pembimbing</h2><p>Pembimbing harus akun aktif dari <?= e($p['department_name']) ?>. Persetujuan laporan lama tetap tercatat atas nama pembimbing sebelumnya.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="field"><label for="spS">Pembimbing baru <span class="req">*</span></label><select class="input" id="spS" name="supervisor_user_id"<?= invalid($err('supervisor'), 'supervisor_user_id') ?>><?php foreach ($supervisors as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (int) $s['id'] === (int) $p['supervisor_user_id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach ?></select><?= field_error($err('supervisor'), 'supervisor_user_id') ?></div>
      <div class="field mb-0"><label for="spR">Alasan <span class="req">*</span></label><input class="input" id="spR" name="reason" maxlength="2000" value="<?= $o('supervisor', 'reason') ?>"<?= invalid($err('supervisor'), 'reason') ?>><?= field_error($err('supervisor'), 'reason') ?></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
  </form>
</dialog>
<dialog class="modal" id="reopenDlg" aria-labelledby="roT"<?= $open('reopen') ?>>
  <form method="post" action="/hr/placements/<?= $id ?>/reopen" data-once>
    <?= csrf_field() ?><input type="hidden" name="expected_version" value="<?= (int) $p['version'] ?>">
    <div class="modal-head"><span class="m-ico"><?= icon('refresh') ?></span><div><h2 id="roT">Buka kembali penempatan</h2><p>Status kembali ke “Menunggu penyelesaian” untuk koreksi laporan. Kuota tidak berubah.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body"><div class="field mb-0"><label for="roR">Alasan <span class="req">*</span></label><textarea class="input" id="roR" name="reason" maxlength="2000"<?= invalid($err('reopen'), 'reason') ?>><?= $o('reopen', 'reason') ?></textarea><?= field_error($err('reopen'), 'reason') ?></div></div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Buka kembali</button></div>
  </form>
</dialog>
<?php endif ?>
