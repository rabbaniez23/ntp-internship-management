<?php
/**
 * H-07 Kuota tahunan. @var int $year @var array $years @var ?array $annual @var array $rows @var array $history
 * @var bool $mismatch @var array $errors @var array $old @var ?string $openForm
 */
$cap = $annual ? (int) $annual['capacity'] : 0;
$used = $annual ? (int) $annual['used_count'] : 0;
$allocated = array_sum(array_map(static fn ($r) => (int) $r['capacity'], $rows));
$unalloc = $cap - $allocated;
$oAlloc = (array) ($old['allocations'] ?? []);
?>
<div class="page-head">
  <div><ol class="crumbs"><li><a href="/hr/dashboard">Dashboard</a></li><li>Kuota tahunan</li></ol><h1>Kuota tahunan <?= $year ?></h1><p>Kuota adalah jumlah <strong>penerimaan per tahun</strong>, bukan kapasitas peserta aktif bersamaan. Peserta yang selesai tetap dihitung.</p></div>
  <div class="actions">
    <form method="get" action="/hr/quotas" id="yearForm" class="field mb-0"><label for="y">Tahun kuota</label>
      <select class="input" id="y" data-nav="/hr/quotas/"><?php foreach ($years as $y): ?><option value="<?= $y ?>"<?= $y === $year ? ' selected' : '' ?>><?= $y ?></option><?php endforeach ?></select></form>
    <button class="btn btn-primary" type="button" data-modal="adjDlg"><?= icon($annual ? 'sliders' : 'plus') ?><?= $annual ? 'Sesuaikan kuota' : 'Buka kuota ' . $year ?></button>
  </div>
</div>

<?php if ($mismatch): ?><div class="alert alert-error"><?= icon('alert') ?><p>Angka terpakai tidak cocok dengan ledger. Jalankan rekonsiliasi: <code>php scripts/daily.php</code>.</p></div><?php endif ?>
<?php if (!$annual): ?>
  <div class="card"><div class="empty"><div class="e-ico"><?= icon('pie', 'ico-lg') ?></div><h4>Kuota <?= $year ?> belum dibuka</h4><p class="small">Atur kapasitas global dan alokasi departemen untuk tahun ini. Angka tahun sebelumnya tidak diteruskan otomatis.</p><button class="btn btn-primary mt-16" type="button" data-modal="adjDlg">Buka kuota <?= $year ?></button></div></div>
<?php else: ?>
<div class="grid grid-4">
  <div class="card stat"><div class="stat-top"><div><div class="label">Kapasitas global <?= $year ?></div><div class="value"><?= $cap ?></div></div><span class="stat-ico"><?= icon('pie') ?></span></div><div class="ctx"><?= (int) $annual['is_open'] === 1 ? 'Penerimaan dibuka' : 'Penerimaan ditutup' ?></div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Teralokasi ke departemen</div><div class="value"><?= $allocated ?></div></div><span class="stat-ico"><?= icon('layers') ?></span></div><div class="meter"><span style="width:<?= $cap > 0 ? min(100, round($allocated / $cap * 100, 1)) : 0 ?>%"></span></div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Belum dialokasikan</div><div class="value"><?= $unalloc ?></div></div><span class="stat-ico gold"><?= icon('hourglass') ?></span></div><div class="ctx"><?= $cap ?> − <?= $allocated ?> (cadangan)</div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Terpakai</div><div class="value"><?= $used ?></div></div><span class="stat-ico green"><?= icon('checkCircle') ?></span></div><div class="ctx">sisa global <?= $cap - $used ?></div></div>
</div>

<div class="card section">
  <div class="card-head"><div><h2>Alokasi per departemen</h2><div class="sub">Kuota global dan departemen diperiksa bersama saat penempatan disahkan.</div></div></div>
  <div class="table-wrap" role="region" aria-label="Tabel alokasi kuota" tabindex="0">
    <table>
      <caption class="sr-only">Alokasi kuota departemen tahun <?= $year ?></caption>
      <thead><tr><th>Departemen</th><th class="text-right">Alokasi</th><th class="text-right">Terpakai</th><th class="text-right">Sisa</th><th style="min-width:200px">Pemakaian</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <?php $c = (int) $r['capacity']; $pct = $c > 0 ? round($r['used'] / $c * 100) : 0; ?>
          <tr><td><strong><?= e($r['name']) ?></strong><?= $r['active'] ? '' : ' <span class="muted small">(nonaktif)</span>' ?></td><td class="text-right"><?= $r['capacity'] === null ? '—' : $c ?></td><td class="text-right"><?= (int) $r['used'] ?></td><td class="text-right"><?= $r['capacity'] === null ? '—' : $c - (int) $r['used'] ?></td>
            <td><div class="meter<?= $pct >= 90 ? ' gold' : '' ?>"><span style="width:<?= min(100, $pct) ?>%"></span></div><span class="xs subtle"><?= $pct ?>%</span></td></tr>
        <?php endforeach ?>
      </tbody>
      <tfoot><tr><th scope="row">Total</th><th class="text-right"><?= $allocated ?></th><th class="text-right"><?= $used ?></th><th class="text-right"><?= $allocated - $used ?></th><th class="xs" style="text-transform:none;letter-spacing:0">+ <?= $unalloc ?> belum dialokasikan</th></tr></tfoot>
    </table>
  </div>
  <p class="xs subtle mt-16"><?= icon('lock', 'ico-sm') ?> Angka “terpakai” dihitung otomatis dari penempatan yang disahkan dan tidak dapat diedit manual.</p>
</div>
<?php endif ?>

<div class="card section">
  <div class="card-head"><h2>Riwayat penyesuaian</h2></div>
  <?php if (!$history): ?><p class="muted">Belum ada penyesuaian untuk tahun <?= $year ?>.</p><?php endif ?>
  <ol class="timeline">
    <?php foreach ($history as $h): ?>
      <?php $a = json_decode((string) $h['after_data'], true) ?: []; $b = json_decode((string) $h['before_data'], true) ?: []; ?>
      <li class="done"><span class="pt"><?= icon('check') ?></span>
        <div class="t"><?= $h['event_type'] === 'quota.created' ? 'Kuota dibuka · kapasitas ' . (int) ($a['capacity'] ?? 0) : 'Kapasitas ' . (int) ($b['capacity'] ?? 0) . ' → ' . (int) ($a['capacity'] ?? 0) . ' · teralokasi ' . array_sum((array) ($a['allocations'] ?? [])) ?></div>
        <div class="d"><?= e(fmt_dt($h['created_at'])) ?> · <?= e((string) $h['actor_name']) ?></div>
        <?php if ($h['reason']): ?><div class="quote">“<?= e($h['reason']) ?>”</div><?php endif ?></li>
    <?php endforeach ?>
  </ol>
</div>

<dialog class="modal" id="adjDlg" aria-labelledby="aT"<?= $openForm === 'adjust' ? ' data-open' : '' ?>>
  <form method="post" action="/hr/quotas/<?= $year ?>" data-once>
    <?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= $annual ? (int) $annual['version'] : 0 ?>">
    <div class="modal-head"><span class="m-ico"><?= icon('sliders') ?></span><div><h2 id="aT"><?= $annual ? 'Sesuaikan kuota' : 'Buka kuota' ?> <?= $year ?></h2><p>Total alokasi tidak boleh melebihi kapasitas global, dan tidak ada angka yang lebih kecil dari yang sudah terpakai.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body">
      <?php if ($errors): ?><div class="alert alert-error"><?= icon('alert') ?><p>Periksa kembali angka kuota.</p></div><?php endif ?>
      <div class="form-grid">
        <div class="field"><label for="qc">Kapasitas global <span class="req">*</span></label><input class="input" type="number" min="<?= $used ?>" id="qc" name="capacity" value="<?= e((string) ($old['capacity'] ?? ($annual ? $cap : 60))) ?>"<?= invalid($errors, 'capacity') ?>><div class="help">Terpakai <?= $used ?>.</div><?= field_error($errors, 'capacity') ?></div>
        <div class="field"><label>Status penerimaan</label><label class="check mt-8"><input type="checkbox" name="is_open" value="1"<?= ($old ? !empty($old['is_open']) : (!$annual || (int) $annual['is_open'] === 1)) ? ' checked' : '' ?>>Penerimaan tahun <?= $year ?> dibuka</label></div>
        <?php foreach ($rows as $r): ?>
          <div class="field"><label for="qa<?= $r['id'] ?>"><?= e($r['name']) ?> <span class="xs muted">(terpakai <?= (int) $r['used'] ?>)</span></label><input class="input" type="number" min="<?= (int) $r['used'] ?>" id="qa<?= $r['id'] ?>" name="allocations[<?= $r['id'] ?>]" value="<?= e((string) ($oAlloc[$r['id']] ?? ($r['capacity'] ?? 0))) ?>"<?= invalid($errors, 'allocations.' . $r['id']) ?>><?= field_error($errors, 'allocations.' . $r['id']) ?></div>
        <?php endforeach ?>
      </div>
      <div class="field mb-0"><label for="qr">Alasan penyesuaian <span class="req">*</span></label><textarea class="input" id="qr" name="reason" maxlength="1000"<?= invalid($errors, 'reason') ?>><?= e((string) ($old['reason'] ?? '')) ?></textarea><?= field_error($errors, 'reason') ?></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Simpan kuota</button></div>
  </form>
</dialog>
