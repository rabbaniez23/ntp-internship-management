<?php
/**
 * H-06 Penempatan (HR): kandidat lolos seleksi + pengesahan, dan daftar penempatan.
 * @var array $waiting @var ?array $selected @var array $rows @var array $filters @var array $counts @var array $departments
 * @var array $years @var string $tab @var array $errors @var array $old
 * @var array $supervisors @var array $load @var array $avail @var int $availYear
 */
use App\Services\DatePeriodService;

$open = array_sum(array_intersect_key($counts, array_flip(['pending_confirmation', 'scheduled', 'active', 'pending_completion'])));
?>
<div class="page-head">
  <div><ol class="crumbs"><li><a href="/hr/dashboard">Dashboard</a></li><li>Penempatan</li></ol><h1>Penempatan</h1><p>Sahkan penerimaan kandidat yang lolos seleksi, lalu pantau konfirmasi dan status magang.</p></div>
  <div class="actions"><a class="btn btn-ghost" href="/hr/quotas"><?= icon('pie') ?>Kuota tahunan</a></div>
</div>

<div class="grid grid-4">
  <div class="card stat"><div class="stat-top"><div><div class="label">Siap disahkan</div><div class="value"><?= count($waiting) ?></div></div><span class="stat-ico gold"><?= icon('hourglass') ?></span></div><div class="ctx">lolos seleksi, belum memakai kuota</div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Menunggu konfirmasi</div><div class="value"><?= (int) $counts['pending_confirmation'] ?></div></div><span class="stat-ico"><?= icon('clock') ?></span></div><div class="ctx">terjadwal: <?= (int) $counts['scheduled'] ?></div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Magang aktif</div><div class="value"><?= (int) $counts['active'] ?></div></div><span class="stat-ico green"><?= icon('briefcase') ?></span></div><div class="ctx">menunggu penyelesaian: <?= (int) $counts['pending_completion'] ?></div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Selesai</div><div class="value"><?= (int) $counts['completed'] ?></div></div><span class="stat-ico"><?= icon('award') ?></span></div><div class="ctx">batal <?= (int) $counts['cancelled'] ?> · dihentikan <?= (int) $counts['terminated'] ?></div></div>
</div>

<div class="card section">
<div class="tabs" role="tablist" aria-label="Penempatan">
  <button role="tab" id="t1" aria-controls="p1" aria-selected="<?= $tab === 'ready' ? 'true' : 'false' ?>">Siap disahkan <span class="count"><?= count($waiting) ?></span></button>
  <button role="tab" id="t2" aria-controls="p2" aria-selected="<?= $tab !== 'ready' ? 'true' : 'false' ?>">Daftar penempatan <span class="count"><?= $open ?></span></button>
</div>

<div role="tabpanel" id="p1" aria-labelledby="t1"<?= $tab === 'ready' ? '' : ' hidden' ?>>
  <?php if (!$waiting): ?>
    <div class="empty"><div class="e-ico"><?= icon('checkCircle', 'ico-lg') ?></div><h4>Tidak ada kandidat yang menunggu</h4><p class="small">Kandidat muncul di sini setelah HR dan departemen sama-sama menyetujui keputusan akhir.</p></div>
  <?php else: ?>
  <div class="grid grid-side">
    <div>
      <ul class="side-nav" style="padding:0">
        <?php foreach ($waiting as $a): ?>
          <li><a href="/hr/placements?app=<?= (int) $a['id'] ?>"<?= $selected && (int) $selected['id'] === (int) $a['id'] ? ' aria-current="true"' : '' ?>><span class="person" style="min-width:0"><?= avatar($a['participant_name'], 'sm') ?><span><span class="name"><?= e($a['participant_name']) ?></span><span class="sub"><?= e($a['department_name']) ?> · <?= e($a['public_number']) ?></span></span></span></a></li>
        <?php endforeach ?>
      </ul>
    </div>

    <?php if ($selected): ?>
      <?php
        $sid = (int) $selected['id'];
        $start = (string) ($old['start_date'] ?? $selected['proposed_start_date']);
        $end = (string) ($old['end_date'] ?? $selected['proposed_end_date']);
        $sup = (string) ($old['supervisor_user_id'] ?? (count($supervisors) === 1 ? $supervisors[0]['id'] : ''));
        $g = $avail['annual']; $d = $avail['dept'];
      ?>
      <form method="post" action="/hr/applications/<?= $sid ?>/accept" id="placeForm" novalidate>
        <?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $selected['version'] ?>">
        <div class="card-head"><div><h2>Sahkan penerimaan — <?= e($selected['participant_name']) ?></h2><div class="sub"><?= e($selected['public_number']) ?> · <?= e($selected['department_name']) ?> · keputusan akhir disetujui HR &amp; departemen</div></div><?= badge('final_approved') ?></div>
        <?php if ($errors): ?><div class="alert alert-error"><?= icon('alert') ?><p>Periksa kembali isian yang ditandai.</p></div><?php endif ?>
        <div class="form-grid">
          <div class="field"><label for="ps">Tanggal mulai final <span class="req">*</span></label><input class="input" type="date" id="ps" name="start_date" value="<?= e($start) ?>"<?= invalid($errors, 'start_date') ?>><div class="help">Usulan peserta: <?= e(fmt_date($selected['proposed_start_date'])) ?></div><?= field_error($errors, 'start_date') ?></div>
          <div class="field"><label for="pe">Tanggal selesai final <span class="req">*</span></label><input class="input" type="date" id="pe" name="end_date" value="<?= e($end) ?>"<?= invalid($errors, 'end_date') ?>><div class="help">Usulan peserta: <?= e(fmt_date($selected['proposed_end_date'])) ?></div><?= field_error($errors, 'end_date') ?></div>
          <div class="field"><label for="pm">Pembimbing <span class="req">*</span></label>
            <select class="input" id="pm" name="supervisor_user_id"<?= invalid($errors, 'supervisor_user_id') ?>>
              <option value="">Pilih pembimbing…</option>
              <?php foreach ($supervisors as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (string) $s['id'] === $sup ? ' selected' : '' ?>><?= e($s['name']) ?> (membimbing <?= (int) ($load[(int) $s['id']] ?? 0) ?>)</option><?php endforeach ?>
            </select><?= field_error($errors, 'supervisor_user_id') ?></div>
          <div class="field"><label>Tahun kuota</label><input class="input" value="<?= (int) $availYear ?>" readonly><div class="help">Ditentukan dari tanggal mulai.</div></div>
          <div class="field span-2"><label for="pn">Catatan untuk peserta <span class="muted small">(opsional)</span></label><textarea class="input" id="pn" name="note" maxlength="1000" style="min-height:70px"><?= e((string) ($old['note'] ?? '')) ?></textarea><?= field_error($errors, 'note') ?></div>
        </div>
        <?php $okDur = $end > $start && DatePeriodService::meetsMinimum($start, $end); ?>
        <div class="alert <?= $okDur ? 'alert-success' : 'alert-warning' ?>"><?= icon($okDur ? 'checkCircle' : 'info') ?><p><?= $okDur ? 'Durasi ' . DatePeriodService::monthsBetween($start, $end) . ' bulan kalender — memenuhi syarat minimal.' : 'Durasi minimal 3 bulan kalender.' ?></p></div>

        <h3>Kuota tahun <?= (int) $availYear ?></h3>
        <?php if (!$g || !$d): ?>
          <div class="alert alert-warning"><?= icon('info') ?><p>Kuota <?= (int) $availYear ?> <?= !$g ? 'belum diatur' : 'belum dialokasikan untuk ' . e($selected['department_name']) ?>. <a href="/hr/quotas/<?= (int) $availYear ?>">Atur kuota</a> sebelum mengesahkan.</p></div>
        <?php else: ?>
          <div class="grid grid-2 mt-8">
            <div class="card" style="box-shadow:none;background:var(--color-background)">
              <div class="label">Kuota global</div>
              <div style="display:flex;align-items:baseline;gap:8px"><span class="value" style="font-size:26px;font-weight:900;color:var(--color-brand)"><?= (int) $g['used_count'] ?> → <?= (int) $g['used_count'] + 1 ?></span><span class="muted small">dari <?= (int) $g['capacity'] ?></span></div>
              <div class="meter mt-8"><span style="width:<?= $g['capacity'] > 0 ? min(100, round(((int) $g['used_count'] + 1) / (int) $g['capacity'] * 100, 1)) : 100 ?>%"></span></div>
            </div>
            <div class="card" style="box-shadow:none;background:var(--color-accent-soft);border-color:#F6E2B0">
              <div class="label">Kuota <?= e($selected['department_name']) ?></div>
              <div style="display:flex;align-items:baseline;gap:8px"><span class="value" style="font-size:26px;font-weight:900;color:var(--color-brand)"><?= (int) $d['used_count'] ?> → <?= (int) $d['used_count'] + 1 ?></span><span class="muted small">dari <?= (int) $d['capacity'] ?></span></div>
              <div class="meter gold mt-8"><span style="width:<?= $d['capacity'] > 0 ? min(100, round(((int) $d['used_count'] + 1) / (int) $d['capacity'] * 100, 1)) : 100 ?>%"></span></div>
            </div>
          </div>
          <?php if ($avail['available'] < 1): ?>
            <div class="alert alert-error mt-16"><?= icon('alert') ?><p>Kuota tidak tersedia<?= (int) $g['is_open'] !== 1 ? ' (penerimaan tahun ini ditutup)' : '' ?>. Kandidat tetap “Lolos seleksi · menunggu kuota” sampai kapasitas ditambah.</p></div>
          <?php endif ?>
        <?php endif ?>
        <p class="xs subtle mt-8"><?= icon('info', 'ico-sm') ?> Angka pratinjau dapat berubah. Kuota dipastikan saat tombol “Sahkan penerimaan” ditekan; jatah tidak kembali walaupun magang selesai.</p>
        <hr>
        <div class="btn-row"><button type="submit" class="btn btn-primary btn-lg" data-confirm-submit="confirmDlg"><?= icon('shield') ?>Sahkan penerimaan</button><a class="btn btn-ghost" href="/applications/<?= $sid ?>">Lihat lamaran</a></div>
      </form>
      <dialog class="modal" id="confirmDlg" aria-labelledby="cT">
        <div class="modal-head"><span class="m-ico"><?= icon('shield') ?></span><div><h2 id="cT">Sahkan penerimaan <?= e($selected['participant_name']) ?>?</h2><p>Tindakan ini memakai <strong>1 kuota global</strong> dan <strong>1 kuota <?= e($selected['department_name']) ?></strong> tahun <?= (int) $availYear ?>. Peserta lalu diminta mengonfirmasi.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
        <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary" form="placeForm">Ya, sahkan</button></div>
      </dialog>
    <?php endif ?>
  </div>
  <?php endif ?>
</div>

<div role="tabpanel" id="p2" aria-labelledby="t2"<?= $tab !== 'ready' ? '' : ' hidden' ?>>
  <form class="toolbar" method="get" action="/hr/placements">
    <input type="hidden" name="tab" value="list">
    <div class="field grow"><label for="q2">Cari peserta</label><div class="input-icon"><?= icon('search') ?><input class="input" id="q2" name="q" type="search" placeholder="Nama, email, atau nomor lamaran" value="<?= e($filters['q']) ?>"></div></div>
    <div class="field"><label for="s2">Status</label><select class="input" id="s2" name="status"><option value="">Semua</option><option value="open"<?= $filters['status'] === 'open' ? ' selected' : '' ?>>Masih berjalan</option>
      <?php foreach (['pending_confirmation', 'scheduled', 'active', 'pending_completion', 'completed', 'cancelled', 'terminated'] as $s): ?><option value="<?= $s ?>"<?= $filters['status'] === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach ?></select></div>
    <div class="field"><label for="d2">Departemen</label><select class="input" id="d2" name="department_id"><option value="">Semua</option><?php foreach ($departments as $dp): ?><option value="<?= (int) $dp['id'] ?>"<?= (string) $filters['department_id'] === (string) $dp['id'] ? ' selected' : '' ?>><?= e($dp['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><label for="y2">Tahun kuota</label><select class="input" id="y2" name="quota_year"><option value="">Semua</option><?php foreach ($years as $y): ?><option value="<?= $y ?>"<?= (string) $filters['quota_year'] === (string) $y ? ' selected' : '' ?>><?= $y ?></option><?php endforeach ?></select></div>
    <button class="btn btn-secondary" type="submit"><?= icon('filter') ?>Terapkan</button>
  </form>
  <?php if (!$rows): ?>
    <p class="muted">Belum ada penempatan yang cocok dengan filter.</p>
  <?php else: ?>
  <div class="table-wrap" role="region" aria-label="Tabel penempatan" tabindex="0"><table>
    <thead><tr><th>Peserta</th><th>Departemen</th><th>Pembimbing</th><th>Periode</th><th>Tahun kuota</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $p): ?>
        <tr><td><span class="person"><?= avatar($p['participant_name'], 'sm') ?><span><span class="name"><?= e($p['participant_name']) ?></span><span class="sub"><?= e($p['public_number']) ?></span></span></span></td><td><?= e($p['department_name']) ?></td><td><?= e($p['supervisor_name']) ?></td>
          <td class="nowrap"><?= e(fmt_date($p['start_date'], true)) ?> – <?= e(fmt_date($p['effective_end_date'] ?? $p['end_date'], true)) ?></td><td><?= (int) $p['quota_year'] ?></td><td><?= badge($p['status']) ?></td>
          <td class="text-right"><a class="btn btn-ghost btn-sm" href="/placements/<?= (int) $p['id'] ?>">Detail</a></td></tr>
      <?php endforeach ?>
    </tbody>
  </table></div>
  <?php endif ?>
</div>
</div>
