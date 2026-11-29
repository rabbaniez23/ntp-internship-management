<?php
/**
 * Kalender tahunan. @var bool $isHr @var int $year @var int $month @var int $deptId @var string $status @var array $departments
 * @var ?string $deptName @var array $conf @var array $plan @var array $detail @var ?array $quota @var int $current @var string $base
 */
$max = max(1, ...array_values($conf));
$q = static fn (array $extra) => $base . '?' . http_build_query(array_filter(['year' => $year, 'department_id' => $isHr && $deptId ? $deptId : null, 'status' => $status ?: null] + $extra));
$deptLabel = $isHr ? ($deptId ? (array_values(array_filter($departments, static fn ($d) => (int) $d['id'] === $deptId))[0]['name'] ?? '') : 'Semua departemen') : (string) $deptName;
?>
<div class="page-head">
  <div><ol class="crumbs"><li><a href="<?= $isHr ? '/hr/dashboard' : '/department/dashboard' ?>">Dashboard</a></li><li><?= e($title) ?></li></ol><h1>Kalender magang <?= $year ?></h1><p>Jumlah peserta unik yang sedang magang pada tiap bulan kalender · <?= e($deptLabel) ?>.</p></div>
  <form class="actions" method="get" action="<?= e($base) ?>" data-autosubmit>
    <div class="field"><label for="y">Tahun kalender</label><select class="input" id="y" name="year"><?php for ($y = $year - 2; $y <= $year + 2; $y++): ?><option<?= $y === $year ? ' selected' : '' ?>><?= $y ?></option><?php endfor ?></select></div>
    <?php if ($isHr): ?><div class="field"><label for="d">Departemen</label><select class="input" id="d" name="department_id"><option value="">Semua departemen</option><?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"<?= (int) $d['id'] === $deptId ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach ?></select></div><?php endif ?>
    <div class="field"><label for="s">Status penempatan</label><select class="input" id="s" name="status"><option value="">Semua</option><option value="confirmed"<?= $status === 'confirmed' ? ' selected' : '' ?>>Terkonfirmasi</option><option value="pending"<?= $status === 'pending' ? ' selected' : '' ?>>Belum dikonfirmasi</option></select></div>
    <noscript><button class="btn btn-secondary" type="submit">Terapkan</button></noscript>
  </form>
</div>

<div class="alert alert-info"><?= icon('pie') ?><p><?php if ($quota): ?><strong>Kuota penerimaan tahun <?= $year ?><?= $isHr && !$deptId ? '' : ' · ' . e($deptLabel) ?>:</strong> <?= (int) $quota['used_count'] ?> dari <?= (int) $quota['capacity'] ?> terpakai · sisa <?= (int) $quota['capacity'] - (int) $quota['used_count'] ?>.<?php else: ?>Kuota tahun <?= $year ?> belum diatur.<?php endif ?> Warna kalender menunjukkan <em>intensitas aktivitas</em> — bulan yang sepi tidak berarti ada sisa kuota di bulan itu.</p></div>

<div class="card">
  <div class="card-head">
    <div class="legend" aria-label="Legenda intensitas">
      <span><i style="background:#fff"></i>Tidak ada</span><span><i style="background:#F4F7FD"></i>Rendah</span><span><i style="background:#E3EBF8"></i>Sedang</span><span><i style="background:#CCDAF1"></i>Tinggi</span>
      <span><span class="badge badge-warning">n rencana</span> belum dikonfirmasi</span>
    </div>
  </div>
  <div class="cal">
    <?php foreach (BULAN as $i => $name): $m = $i + 1; $n = $conf[$m]; $r = $n / $max; $lvl = $n === 0 ? 0 : ($r <= .34 ? 1 : ($r <= .67 ? 2 : 3)); ?>
      <a class="month<?= $current === $m ? ' current' : '' ?>" href="<?= e($q(['month' => $m])) ?>#detail" data-lvl="<?= $lvl ?>" aria-label="<?= e($name) ?>: <?= $n ?> peserta terkonfirmasi<?= $plan[$m] ? ', ' . $plan[$m] . ' rencana belum dikonfirmasi' : '' ?>"<?= $month === $m ? ' style="outline:2px solid var(--color-brand)"' : '' ?>>
        <span class="m"><?= e($name) ?><?php if ($current === $m): ?><span class="badge badge-brand no-dot">Bulan ini</span><?php endif ?></span>
        <span class="n"><?= $n ?></span><span class="lbl">peserta terkonfirmasi</span>
        <span class="foot"><?= $plan[$m] ? '<span class="badge badge-warning">' . $plan[$m] . ' rencana</span>' : '<span class="xs subtle">Tidak ada rencana tertunda</span>' ?></span>
      </a>
    <?php endforeach ?>
  </div>
  <details class="mt-16"><summary class="small strong" style="cursor:pointer;color:var(--color-brand)">Lihat sebagai tabel</summary>
    <div class="table-wrap mt-8"><table><thead><tr><th>Bulan</th><th class="text-right">Terkonfirmasi</th><th class="text-right">Rencana belum dikonfirmasi</th></tr></thead><tbody>
      <?php foreach (BULAN as $i => $name): ?><tr><td><strong><?= e($name) ?> <?= $year ?></strong></td><td class="text-right"><?= $conf[$i + 1] ?></td><td class="text-right"><?= $plan[$i + 1] ?></td></tr><?php endforeach ?>
    </tbody></table></div></details>
</div>

<?php if ($month >= 1 && $month <= 12): ?>
  <div class="card section" id="detail">
    <div class="card-head"><div><h2>Detail <?= e(BULAN[$month - 1]) ?> <?= $year ?></h2><div class="sub">Peserta yang periodenya beririsan dengan bulan ini</div></div><span class="badge badge-brand no-dot"><?= count($detail) ?> peserta</span></div>
    <?php if (!$detail): ?><p class="muted">Tidak ada peserta magang pada bulan ini.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Peserta</th><th>Departemen</th><th>Periode</th><th style="min-width:220px">Rentang di bulan ini</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($detail as $p):
          $days = (int) substr($p['month_end'], 8, 2);
          $l = ((int) substr($p['from'], 8, 2) - 1) / $days * 100;
          $w = ((int) substr($p['to'], 8, 2) - (int) substr($p['from'], 8, 2) + 1) / $days * 100; ?>
          <tr><td><a class="person" href="/placements/<?= (int) $p['id'] ?>"><?= avatar($p['participant_name'], 'sm') ?><span class="name"><?= e($p['participant_name']) ?></span></a></td><td><?= e($p['department_name']) ?></td>
            <td class="nowrap"><?= e(fmt_date($p['start_date'], true)) ?> – <?= e(fmt_date($p['effective_end_date'] ?? $p['end_date'], true)) ?></td>
            <td><div style="height:10px;background:var(--color-neutral-soft);border-radius:999px;position:relative" title="<?= (int) substr($p['from'], 8, 2) ?>–<?= (int) substr($p['to'], 8, 2) ?> <?= e(BULAN[$month - 1]) ?>"><span style="position:absolute;left:<?= round($l, 1) ?>%;width:<?= round($w, 1) ?>%;top:0;bottom:0;border-radius:999px;background:<?= $p['status'] === 'pending_confirmation' ? 'var(--color-accent)' : 'var(--color-brand)' ?>"></span></div></td>
            <td><?= badge($p['status']) ?></td></tr>
        <?php endforeach ?>
      </tbody>
    </table></div>
    <?php endif ?>
  </div>
<?php endif ?>
