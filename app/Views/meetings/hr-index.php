<?php
/**
 * H-04 Pertemuan (HR). @var array $upcoming @var array $history @var array $ready @var int $thisWeek
 * @var int $unconfirmed @var array $resched @var array $overdue @var int $doneMonth
 */
use App\Support\View;

$follow = count($resched) + count($overdue) + count($ready);
?>
<div class="page-head">
  <div><ol class="crumbs"><li><a href="/hr/dashboard">Dashboard</a></li><li>Pertemuan</li></ol><h1>Pertemuan</h1><p>Jadwal pertemuan seleksi dengan peserta dan departemen. Waktu dalam WIB.</p></div>
</div>

<div class="grid grid-4">
  <div class="card stat"><div class="stat-top"><div><div class="label">7 hari ke depan</div><div class="value"><?= (int) $thisWeek ?></div></div><span class="stat-ico"><?= icon('calendar') ?></span></div><div class="ctx">dari <?= count($upcoming) ?> pertemuan terjadwal</div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Belum dikonfirmasi</div><div class="value"><?= (int) $unconfirmed ?></div></div><span class="stat-ico gold"><?= icon('hourglass') ?></span></div><div class="ctx">ada peserta rapat belum menjawab</div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Minta jadwal lain</div><div class="value"><?= count($resched) ?></div></div><span class="stat-ico red"><?= icon('refresh') ?></span></div><div class="ctx">perlu dijadwal ulang</div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Selesai bulan ini</div><div class="value"><?= (int) $doneMonth ?></div></div><span class="stat-ico green"><?= icon('checkCircle') ?></span></div><div class="ctx">siap dijadwalkan: <?= count($ready) ?></div></div>
</div>

<div class="card section">
  <div class="tabs" role="tablist" aria-label="Pertemuan">
    <button role="tab" id="t1" aria-controls="p1" aria-selected="true">Mendatang <span class="count"><?= count($upcoming) ?></span></button>
    <button role="tab" id="t2" aria-controls="p2">Perlu tindak lanjut <span class="count"><?= $follow ?></span></button>
    <button role="tab" id="t3" aria-controls="p3">Riwayat</button>
  </div>
  <div role="tabpanel" id="p1" aria-labelledby="t1">
    <?php if (!$upcoming): ?>
      <div class="empty"><div class="e-ico"><?= icon('calendar', 'ico-lg') ?></div><h4>Belum ada pertemuan terjadwal</h4><p class="small">Jadwalkan dari halaman detail lamaran yang berkasnya sudah disetujui.</p></div>
    <?php else: ?>
      <ul class="list"><?php foreach ($upcoming as $m): ?><?= View::partial('partials/meeting-item', ['m' => $m]) ?><?php endforeach ?></ul>
    <?php endif ?>
  </div>
  <div role="tabpanel" id="p2" aria-labelledby="t2" hidden>
    <?php if ($follow === 0): ?>
      <div class="empty"><div class="e-ico"><?= icon('checkCircle', 'ico-lg') ?></div><h4>Tidak ada tindak lanjut</h4><p class="small">Semua pertemuan sudah tertangani.</p></div>
    <?php endif ?>
    <ul class="list">
      <?php foreach ($overdue as $m): ?>
        <li><span class="person"><?= avatar($m['participant_name'], 'sm') ?><span><span class="name"><?= e($m['participant_name']) ?></span><span class="sub">Waktu pertemuan sudah lewat (<?= e(fmt_dt($m['starts_at'], true)) ?>) · catat hasil, tidak hadir, atau batalkan</span></span></span><a class="btn btn-primary btn-sm" href="/meetings/<?= (int) $m['id'] ?>">Catat hasil</a></li>
      <?php endforeach ?>
      <?php foreach ($resched as $m): ?>
        <?php $who = array_values(array_filter($m['people'], static fn ($u) => $u['response'] === 'reschedule_requested')); ?>
        <li><span class="person"><?= avatar($m['participant_name'], 'sm') ?><span><span class="name"><?= e($m['participant_name']) ?></span><span class="sub"><?= e(implode(', ', array_column($who, 'name'))) ?> meminta jadwal lain · <?= e(fmt_dt($m['starts_at'], true)) ?></span></span></span><a class="btn btn-primary btn-sm" href="/meetings/<?= (int) $m['id'] ?>#ubah">Jadwalkan ulang</a></li>
      <?php endforeach ?>
      <?php foreach ($ready as $a): ?>
        <li><span class="person"><?= avatar($a['participant_name'], 'sm') ?><span><span class="name"><?= e($a['participant_name']) ?></span><span class="sub"><?= e($a['public_number']) ?> · <?= e($a['department_name']) ?> · berkas disetujui, belum ada jadwal</span></span></span><a class="btn btn-secondary btn-sm" href="/applications/<?= (int) $a['id'] ?>#jadwal">Jadwalkan</a></li>
      <?php endforeach ?>
    </ul>
  </div>
  <div role="tabpanel" id="p3" aria-labelledby="t3" hidden>
    <?php if (!$history): ?>
      <p class="muted">Belum ada riwayat pertemuan.</p>
    <?php else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Tanggal</th><th>Kandidat</th><th>Departemen</th><th>Hasil</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($history as $m): ?>
            <tr><td class="nowrap"><?= e(fmt_dt($m['starts_at'], true)) ?></td><td><strong><?= e($m['participant_name']) ?></strong><div class="xs subtle"><?= e($m['public_number']) ?></div></td><td><?= e($m['department_name']) ?></td><td><?= badge($m['status']) ?></td>
              <td class="text-right"><a class="btn btn-link btn-sm" href="/meetings/<?= (int) $m['id'] ?>">Detail</a><?php if ($m['application_status'] === 'awaiting_final_decision'): ?><a class="btn btn-link btn-sm" href="/applications/<?= (int) $m['application_id'] ?>">Keputusan akhir</a><?php endif ?></td></tr>
          <?php endforeach ?>
        </tbody>
      </table></div>
    <?php endif ?>
  </div>
</div>
