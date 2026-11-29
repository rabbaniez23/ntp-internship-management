<?php
/**
 * P-05 konfirmasi penempatan + P-10 magang aktif/riwayat (peserta).
 * @var array $p @var ?array $change @var array $approvals @var array $changes @var array $check @var array $reports
 * @var string $today @var array $errors @var array $old @var ?string $openForm @var string $role @var ?string $myRole
 */
use App\Services\DatePeriodService;
use App\Support\Clock;
use App\Support\View;

$id = (int) $p['id'];
$st = $p['status'];
$diff = $p['start_date'] !== $p['proposed_start_date'] || $p['end_date'] !== $p['proposed_end_date'];
$totalDays = (new DateTimeImmutable($p['start_date']))->diff(new DateTimeImmutable($p['end_date']))->days + 1;
$doneDays = $today < $p['start_date'] ? 0 : min($totalDays, (new DateTimeImmutable($p['start_date']))->diff(new DateTimeImmutable(min($today, $p['end_date'])))->days + 1);
$progress = $totalDays > 0 ? (int) round($doneDays / $totalDays * 100) : 0;
$left = max(0, (new DateTimeImmutable($today))->diff(new DateTimeImmutable($p['end_date']))->days * ($today <= $p['end_date'] ? 1 : 0));
?>
<div class="page-head">
  <div>
    <ol class="crumbs"><li><a href="/participant/dashboard">Dashboard</a></li><li>Magang saya</li></ol>
    <h1>Magang saya</h1>
    <p>Konfirmasi penempatan, periode, dan riwayat magang.</p>
  </div>
  <div class="actions"><?= badge($st) ?></div>
</div>

<?php if ($st === 'pending_confirmation'): ?>
  <div class="next-action">
    <div class="na-ico"><?= icon('briefcase', 'ico-lg') ?></div>
    <div class="na-body">
      <span class="eyebrow dark" style="margin-bottom:2px">Perlu tindakanmu</span>
      <h3>Selamat! HR telah mengesahkan penempatanmu</h3>
      <p class="muted mb-0">Periksa periode final dan pembimbing di bawah, lalu konfirmasi penempatan.</p>
    </div>
    <form method="post" action="/participant/placements/<?= $id ?>/confirm" data-once><?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $p['version'] ?>">
      <button class="btn btn-primary" type="submit"><?= icon('check') ?>Konfirmasi penempatan</button></form>
  </div>
<?php elseif ($st === 'scheduled'): ?>
  <div class="alert alert-success"><?= icon('checkCircle') ?><p>Penempatan sudah kamu konfirmasi. Magang dimulai <strong><?= e(fmt_date($p['start_date'])) ?></strong>; HR akan mengonfirmasi hari pertamamu.</p></div>
<?php elseif (in_array($st, ['cancelled', 'terminated'], true)): ?>
  <div class="alert alert-error"><?= icon('xCircle') ?><p><strong>Penempatan <?= $st === 'cancelled' ? 'dibatalkan' : 'dihentikan' ?>.</strong> <?= e((string) $p['closure_reason']) ?></p></div>
<?php elseif ($st === 'completed'): ?>
  <div class="alert alert-success"><?= icon('award') ?><p><strong>Magang selesai.</strong> Terima kasih atas kontribusimu di <?= e($p['department_name']) ?>. Riwayat bersifat baca-saja.</p></div>
<?php endif ?>

<?php if (in_array($st, ['active', 'pending_completion', 'completed', 'terminated'], true)): ?>
  <div class="grid grid-4">
    <div class="card stat"><div class="stat-top"><div><div class="label">Status</div><div class="value" style="font-size:22px"><?= e(status_label($st)) ?></div></div><span class="stat-ico green"><?= icon('briefcase') ?></span></div><div class="ctx">sejak <?= $p['actual_started_at'] ? e(fmt_date(Clock::toLocal($p['actual_started_at'])->format('Y-m-d'), true)) : '—' ?></div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Progres periode</div><div class="value"><?= $progress ?>%</div></div><span class="stat-ico"><?= icon('trend') ?></span></div><div class="meter"><span style="width:<?= $progress ?>%"></span></div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Laporan disetujui</div><div class="value"><?= (int) $reports['ok'] ?><small> / <?= (int) $reports['n'] ?></small></div></div><span class="stat-ico gold"><?= icon('clipboard') ?></span></div><div class="ctx">+ laporan akhir</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Selesai pada</div><div class="value" style="font-size:22px"><?= e(fmt_date($p['end_date'], true)) ?></div></div><span class="stat-ico"><?= icon('flag') ?></span></div><div class="ctx"><?= $today <= $p['end_date'] ? $left . ' hari lagi' : 'periode berakhir' ?></div></div>
  </div>
<?php endif ?>

<div class="grid grid-main">
  <div class="stack">
    <div class="card">
      <h2>Detail penempatan</h2>
      <div class="grid grid-2 mt-16">
        <div class="card" style="box-shadow:none;background:var(--color-background)">
          <span class="eyebrow dark">Usulanmu</span>
          <div class="kv"><span>Mulai</span><span><?= e(fmt_date($p['proposed_start_date'])) ?></span></div>
          <div class="kv"><span>Selesai</span><span><?= e(fmt_date($p['proposed_end_date'])) ?></span></div>
          <div class="kv"><span>Durasi</span><span><?= DatePeriodService::monthsBetween($p['proposed_start_date'], $p['proposed_end_date']) ?> bulan</span></div>
        </div>
        <div class="card" style="box-shadow:none;border-color:var(--color-brand);background:var(--color-brand-50)">
          <span class="eyebrow">Periode final dari HR</span>
          <div class="kv"><span>Mulai</span><span><?= e(fmt_date($p['start_date'])) ?></span></div>
          <div class="kv"><span>Selesai</span><span><?= e(fmt_date($p['end_date'])) ?></span></div>
          <div class="kv"><span>Durasi</span><span><?= DatePeriodService::monthsBetween($p['start_date'], $p['end_date']) ?> bulan</span></div>
        </div>
      </div>
      <?php if ($diff): ?><div class="alert alert-warning mt-16"><?= icon('info') ?><p>Periode final <strong>berbeda</strong> dari usulanmu. Ajukan perubahan bila periode ini tidak memungkinkan.</p></div><?php endif ?>
      <dl class="dl">
        <dt>Departemen</dt><dd><?= e($p['department_name']) ?></dd>
        <dt>Pembimbing</dt><dd><?= e($p['supervisor_name']) ?></dd>
        <dt>Tahun kuota</dt><dd><?= (int) $p['quota_year'] ?></dd>
        <dt>Nomor lamaran</dt><dd><?= e($p['public_number']) ?></dd>
      </dl>
      <?php if (in_array($st, ['active', 'pending_completion', 'completed'], true)): ?>
        <hr>
        <h3>Syarat penyelesaian</h3>
        <ul class="checklist">
          <?php foreach ($check['items'] as [$label, $ok, $detail]): ?><li><?= icon($ok ? 'checkCircle' : 'clock', $ok ? 'ok' : 'wait') ?><?= e($label) ?> <span class="muted small">(<?= e($detail) ?>)</span></li><?php endforeach ?>
          <li><?= icon($st === 'completed' ? 'checkCircle' : 'clock', $st === 'completed' ? 'ok' : 'wait') ?>Konfirmasi penyelesaian oleh HR</li>
        </ul>
        <div class="btn-row mt-16"><a class="btn btn-primary" href="/participant/reports"><?= icon('clipboard') ?>Laporan mingguan</a><a class="btn btn-ghost" href="/participant/final-report"><?= icon('award') ?>Laporan akhir</a></div>
      <?php endif ?>
      <?php if (in_array($st, ['pending_confirmation', 'scheduled'], true)): ?>
        <hr>
        <div class="btn-row"><button class="btn btn-ghost" type="button" data-modal="cancelReqDlg"><?= icon('xCircle') ?>Minta pembatalan</button></div>
      <?php endif ?>
    </div>
  </div>
  <aside class="stack">
    <?php if (in_array($st, ['pending_confirmation', 'scheduled', 'active', 'pending_completion'], true)): ?>
      <?= View::partial('partials/change-request', get_defined_vars()) ?>
    <?php endif ?>
    <div class="card">
      <h3>Yang terjadi selanjutnya</h3>
      <ol class="timeline mt-16">
        <li class="<?= $p['participant_confirmed_at'] ? 'done' : 'now' ?>"><span class="pt"><?= icon('check') ?></span><div class="t">Kamu konfirmasi penempatan</div><div class="d"><?= $p['participant_confirmed_at'] ? e(fmt_dt($p['participant_confirmed_at'], true)) : 'Menunggu' ?></div></li>
        <li class="<?= $p['actual_started_at'] ? 'done' : '' ?>"><span class="pt"><?= icon('check') ?></span><div class="t">HR mengonfirmasi hari pertama</div><div class="d"><?= e(fmt_date($p['start_date'])) ?></div></li>
        <li class="<?= $p['actual_started_at'] ? 'done' : '' ?>"><span class="pt"><?= icon('check') ?></span><div class="t">Laporan mingguan dibuka</div><div class="d">Tenggat 2 hari setelah akhir tiap minggu, 23.59 WIB</div></li>
        <li class="<?= $st === 'completed' ? 'done' : '' ?>"><span class="pt"><?= icon('check') ?></span><div class="t">Laporan akhir &amp; penyelesaian</div><div class="d"><?= e(fmt_date($p['end_date'])) ?></div></li>
      </ol>
    </div>
  </aside>
</div>

<?php if (in_array($st, ['pending_confirmation', 'scheduled'], true)): ?>
<dialog class="modal" id="cancelReqDlg" aria-labelledby="crT"<?= $openForm === 'cancelreq' ? ' data-open' : '' ?>>
  <form method="post" action="/participant/placements/<?= $id ?>/cancellation-request" data-once>
    <?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $p['version'] ?>">
    <div class="modal-head"><span class="m-ico red"><?= icon('alert') ?></span><div><h2 id="crT">Minta pembatalan penempatan</h2><p>Permintaan dikirim ke HR. Penempatan tetap berlaku sampai HR memutuskan.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body"><div class="field mb-0"><label for="crR">Alasan <span class="req">*</span></label><textarea class="input" id="crR" name="reason" maxlength="2000"<?= invalid($openForm === 'cancelreq' ? $errors : [], 'reason') ?>><?= e($openForm === 'cancelreq' ? (string) ($old['reason'] ?? '') : '') ?></textarea><?= field_error($openForm === 'cancelreq' ? $errors : [], 'reason') ?></div></div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-danger">Kirim permintaan</button></div>
  </form>
</dialog>
<?php endif ?>
