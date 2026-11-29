<?php
/**
 * H-02 / D-02 Daftar lamaran. Filter tersimpan di URL (bertahan saat buka detail lalu kembali).
 * @var string $role @var string $basePath @var string $heading @var array $filters @var array $rows
 * @var int $total @var int $page @var int $perPage @var array $counts @var array $departments
 */

use App\Support\Status;

$q = static fn (array $over = []) => url($basePath, array_merge($filters, ['per_page' => $perPage !== 20 ? $perPage : null], $over));
$pages = max(1, (int) ceil($total / $perPage));
$sortLink = static function (string $key, string $label) use ($filters, $q): string {
    $active = $filters['sort'] === $key;
    $dir = $active && $filters['dir'] === 'asc' ? 'desc' : 'asc';
    $aria = $active ? ($filters['dir'] === 'asc' ? 'ascending' : 'descending') : 'none';
    return '<a class="th-sort" href="' . e($q(['sort' => $key, 'dir' => $dir, 'page' => null])) . '" aria-sort="' . $aria . '" style="text-decoration:none">' . e($label) . ($active ? ' ' . icon($filters['dir'] === 'asc' ? 'chevronDown' : 'chevronDown', 'ico-sm') : '') . '</a>';
};
$waiting = static function (array $row) use ($role): string {
    $roles = $row['pending_roles'] ? explode(',', (string) $row['pending_roles']) : [];
    return match ($row['status']) {
        'submitted', 'under_review' => $roles ? implode(' · ', array_map(static fn ($x) => $x === 'hr' ? 'HR' : 'Dept', $roles)) : '—',
        'revision_requested'        => 'Peserta (revisi)',
        'document_approved'         => 'HR (jadwal pertemuan)',
        'meeting_scheduled'         => 'Pertemuan',
        'awaiting_final_decision'   => 'Keputusan akhir',
        'final_approved'            => 'HR (penempatan)',
        default                     => '—',
    };
};
$tabs = ['' => 'Semua', 'review' => 'Review berkas', 'meeting' => 'Pertemuan & keputusan', 'placement' => 'Penempatan', 'closed' => 'Selesai / ditutup'];
?>
<div class="page-head">
  <div>
    <ol class="crumbs"><li><a href="<?= $role === 'hr' ? '/hr/dashboard' : '/department/dashboard' ?>">Dashboard</a></li><li><?= e($role === 'hr' ? 'Lamaran' : 'Kandidat') ?></li></ol>
    <h1><?= e($heading) ?></h1>
    <p><?= $role === 'hr' ? 'Semua lamaran magang yang sudah dikirim. Kolom “Menunggu” menandai pihak yang belum memutuskan.' : 'Hanya lamaran yang memilih departemenmu.' ?></p>
  </div>
  <?php if ($role === 'hr'): ?><div class="actions"><a class="btn btn-ghost" href="/hr/export"><?= icon('download') ?>Ekspor CSV</a></div><?php endif ?>
</div>

<div class="card">
  <nav class="segmented" style="margin-bottom:20px" aria-label="Fase">
    <?php foreach ($tabs as $key => $label): $n = $key === '' ? $counts['all'] : $counts[$key]; ?>
      <a href="<?= e($q(['phase' => $key ?: null, 'page' => null])) ?>"<?= $filters['phase'] === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span class="count"><?= (int) $n ?></span></a>
    <?php endforeach ?>
  </nav>
  <form class="toolbar" method="get" action="<?= e($basePath) ?>">
    <?php if ($filters['phase']): ?><input type="hidden" name="phase" value="<?= e($filters['phase']) ?>"><?php endif ?>
    <div class="field grow"><label for="q">Cari</label><div class="input-icon"><?= icon('search') ?><input class="input" id="q" name="q" type="search" placeholder="Nama, email, atau nomor lamaran" value="<?= e($filters['q']) ?>"></div></div>
    <div class="field"><label for="st">Status</label><select class="input" id="st" name="status"><option value="">Semua status</option>
      <?php foreach (Status::APPLICATION as $s): if ($s === 'draft') { continue; } ?><option value="<?= e($s) ?>"<?= $filters['status'] === $s ? ' selected' : '' ?>><?= e(Status::label($s)) ?></option><?php endforeach ?>
    </select></div>
    <?php if ($departments): ?>
      <div class="field"><label for="dp">Departemen</label><select class="input" id="dp" name="department_id"><option value="">Semua</option>
        <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"<?= $filters['department_id'] === (string) $d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach ?>
      </select></div>
    <?php endif ?>
    <button class="btn btn-secondary" type="submit"><?= icon('filter', 'ico-sm') ?>Terapkan</button>
    <?php if ($filters['q'] || $filters['status'] || $filters['department_id'] || $filters['phase']): ?><a class="btn btn-link" href="<?= e($basePath) ?>">Reset filter</a><?php endif ?>
  </form>

  <?php if (!$rows): ?>
    <div class="empty"><div class="e-ico"><?= icon('search', 'ico-lg') ?></div><h3><?= $total === 0 && !$filters['q'] && !$filters['status'] && !$filters['phase'] ? 'Belum ada lamaran untuk ditinjau' : 'Tidak ada lamaran yang cocok' ?></h3><p>Coba ubah kata kunci atau reset filter.</p></div>
  <?php else: ?>
    <div class="table-wrap" role="region" aria-label="Tabel lamaran" tabindex="0">
      <table>
        <caption class="sr-only">Daftar lamaran</caption>
        <thead><tr>
          <th><?= $sortLink('number', 'No. lamaran') ?></th>
          <th><?= $sortLink('name', 'Kandidat') ?></th>
          <?php if ($role === 'hr'): ?><th>Departemen</th><?php endif ?>
          <th><?= $sortLink('date', 'Diajukan') ?></th>
          <th>Versi</th><th>Status</th><th>Menunggu</th><th></th>
        </tr></thead>
        <tbody>
          <?php foreach ($rows as $row): $href = '/applications/' . (int) $row['id']; ?>
            <tr>
              <td class="nowrap"><a class="strong" href="<?= e($href) ?>" style="text-decoration:none"><?= e($row['public_number']) ?></a></td>
              <td><a class="person" href="<?= e($href) ?>"><?= avatar($row['participant_name'], 'sm') ?><span><span class="name"><?= e($row['participant_name']) ?></span><span class="sub"><?= e($row['participant_email']) ?></span></span></a></td>
              <?php if ($role === 'hr'): ?><td><?= e($row['department_name']) ?></td><?php endif ?>
              <td class="nowrap"><?= e(fmt_date(substr((string) ($row['submitted_at'] ?? $row['created_at']), 0, 10), true)) ?></td>
              <td>v<?= (int) $row['current_submission_version'] ?></td>
              <td><?= badge($row['status']) ?></td>
              <td class="small"><?= e($waiting($row)) ?></td>
              <td class="text-right"><a class="btn btn-ghost btn-sm" href="<?= e($href) ?>">Detail <?= icon('chevronRight', 'ico-sm') ?></a></td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
  <?php endif ?>

  <div class="pagination">
    <span>Menampilkan <?= $rows ? (($page - 1) * $perPage + 1) . '–' . (($page - 1) * $perPage + count($rows)) : 0 ?> dari <?= $total ?> lamaran</span>
    <form method="get" action="<?= e($basePath) ?>" style="display:flex;gap:12px;align-items:center">
      <?php foreach ($filters as $k => $val): if ($val !== '' && $k !== 'sort' && $k !== 'dir') { ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($val) ?>"><?php } endforeach ?>
      <label class="xs" for="pp">Per halaman</label>
      <select class="input" id="pp" name="per_page" style="min-height:38px;width:auto;padding:6px 36px 6px 10px;font-size:14px" data-autosubmit>
        <?php foreach ([20, 50, 100] as $n): ?><option<?= $perPage === $n ? ' selected' : '' ?>><?= $n ?></option><?php endforeach ?>
      </select>
      <noscript><button class="btn btn-ghost btn-sm" type="submit">Terapkan</button></noscript>
      <nav class="pager" aria-label="Halaman">
        <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e($q(['page' => $page - 1])) ?>" aria-label="Sebelumnya">‹</a><?php endif ?>
        <span class="btn btn-sm" aria-current="page" style="background:var(--color-brand);color:#fff">Halaman <?= $page ?> / <?= $pages ?></span>
        <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= e($q(['page' => $page + 1])) ?>" aria-label="Berikutnya">›</a><?php endif ?>
      </nav>
    </form>
  </div>
</div>
<?php \App\Support\View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  document.querySelectorAll('[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });
</script>
<?php \App\Support\View::end() ?>
