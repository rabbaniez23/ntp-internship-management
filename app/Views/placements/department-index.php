<?php
/** D-04 Peserta departemen. @var array $rows @var array $counts @var array $filters @var bool $mine */
?>
<div class="page-head">
  <div><ol class="crumbs"><li><a href="/department/dashboard">Dashboard</a></li><li>Peserta departemen</li></ol><h1>Peserta departemen</h1><p>Peserta magang yang ditempatkan di departemenmu.</p></div>
</div>
<div class="grid grid-4">
  <div class="card stat"><div class="stat-top"><div><div class="label">Aktif</div><div class="value"><?= (int) $counts['active'] ?></div></div><span class="stat-ico green"><?= icon('briefcase') ?></span></div><div class="ctx">sedang magang</div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Akan mulai</div><div class="value"><?= (int) $counts['scheduled'] + (int) $counts['pending_confirmation'] ?></div></div><span class="stat-ico"><?= icon('calendar') ?></span></div><div class="ctx">menunggu konfirmasi: <?= (int) $counts['pending_confirmation'] ?></div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Menunggu penyelesaian</div><div class="value"><?= (int) $counts['pending_completion'] ?></div></div><span class="stat-ico gold"><?= icon('flag') ?></span></div><div class="ctx">periode berakhir</div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Selesai</div><div class="value"><?= (int) $counts['completed'] ?></div></div><span class="stat-ico"><?= icon('award') ?></span></div><div class="ctx">riwayat departemen</div></div>
</div>
<div class="card section">
  <form class="toolbar" method="get" action="/department/participants">
    <div class="field grow"><label for="q">Cari peserta</label><div class="input-icon"><?= icon('search') ?><input class="input" id="q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Nama atau nomor lamaran"></div></div>
    <div class="field"><label for="s">Status</label><select class="input" id="s" name="status"><option value="">Semua</option><option value="open"<?= $filters['status'] === 'open' ? ' selected' : '' ?>>Masih berjalan</option>
      <?php foreach (['pending_confirmation', 'scheduled', 'active', 'pending_completion', 'completed', 'cancelled', 'terminated'] as $s): ?><option value="<?= $s ?>"<?= $filters['status'] === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach ?></select></div>
    <label class="check small" style="align-self:center"><input type="checkbox" name="mine" value="1"<?= $mine ? ' checked' : '' ?>>Hanya bimbinganku</label>
    <button class="btn btn-secondary" type="submit"><?= icon('filter') ?>Terapkan</button>
  </form>
  <?php if (!$rows): ?>
    <div class="empty"><div class="e-ico"><?= icon('users', 'ico-lg') ?></div><h4>Belum ada peserta</h4><p class="small">Peserta tampil di sini setelah HR mengesahkan penempatan di departemenmu.</p></div>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Peserta</th><th>Pembimbing</th><th>Periode</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $p): ?>
        <tr><td><span class="person"><?= avatar($p['participant_name'], 'sm') ?><span><span class="name"><?= e($p['participant_name']) ?></span><span class="sub"><?= e($p['public_number']) ?></span></span></span></td><td><?= e($p['supervisor_name']) ?></td>
          <td class="nowrap"><?= e(fmt_date($p['start_date'], true)) ?> – <?= e(fmt_date($p['effective_end_date'] ?? $p['end_date'], true)) ?></td><td><?= badge($p['status']) ?></td>
          <td class="text-right"><a class="btn btn-ghost btn-sm" href="/placements/<?= (int) $p['id'] ?>">Detail</a></td></tr>
      <?php endforeach ?>
    </tbody>
  </table></div>
  <?php endif ?>
</div>
