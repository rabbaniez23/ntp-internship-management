<?php
/** H-10 Ekspor CSV. @var array $departments @var array $recent @var array $years */
$kinds = [
    'applications' => ['file', 'Lamaran', 'Status, departemen, tanggal'],
    'placements'   => ['briefcase', 'Penempatan', 'Periode, pembimbing, kuota'],
    'reports'      => ['clipboard', 'Laporan', 'Progres & keterlambatan'],
    'quotas'       => ['pie', 'Kuota', 'Alokasi & pemakaian'],
];
$labels = ['lamaran' => 'Lamaran', 'penempatan' => 'Penempatan', 'laporan' => 'Laporan', 'kuota' => 'Kuota'];
?>
<div class="page-head"><div><ol class="crumbs"><li><a href="/hr/dashboard">Dashboard</a></li><li>Ekspor CSV</li></ol><h1>Ekspor CSV</h1><p>Unduh data sesuai filter. Catatan internal, password, dan token tidak pernah disertakan.</p></div></div>

<div class="grid grid-main">
  <form class="card" id="expForm" method="get" action="/exports/applications.csv">
    <h2>1. Pilih jenis data</h2>
    <div class="radio-cards mt-16" role="radiogroup" aria-label="Jenis data">
      <?php foreach ($kinds as $k => [$ico, $label, $sub]): ?>
        <label class="radio-card"><input type="radio" name="_kind" value="<?= $k ?>"<?= $k === 'applications' ? ' checked' : '' ?>><?= icon($ico, 'ico-lg') ?><strong><?= e($label) ?></strong><span class="xs muted"><?= e($sub) ?></span></label>
      <?php endforeach ?>
    </div>
    <h2 class="mt-32">2. Filter</h2>
    <div class="form-grid mt-16">
      <div class="field"><label for="f1">Tahun kuota <span class="muted small">(penempatan &amp; kuota)</span></label><select class="input" id="f1" name="quota_year"><option value="">Semua</option><?php foreach ($years as $y): ?><option value="<?= $y ?>"><?= $y ?></option><?php endforeach ?></select></div>
      <div class="field"><label for="f2">Departemen</label><select class="input" id="f2" name="department_id"><option value="">Semua</option><?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach ?></select></div>
      <div class="field"><label for="f3">Cari nama</label><input class="input" id="f3" name="q" placeholder="Opsional"></div>
    </div>
    <div class="alert alert-info"><?= icon('info') ?><p class="small">File memakai pemisah titik koma (;) dan UTF-8 sehingga langsung terbaca di Excel berbahasa Indonesia.</p></div>
    <hr>
    <div class="btn-row"><button class="btn btn-primary btn-lg" type="submit"><?= icon('download') ?>Unduh CSV</button></div>
  </form>
  <aside class="card">
    <h3>Ekspor terakhir</h3>
    <?php if (!$recent): ?><p class="small muted">Belum ada ekspor.</p><?php endif ?>
    <ul class="list mt-8">
      <?php foreach ($recent as $x): $a = json_decode((string) $x['after_data'], true) ?: []; ?>
        <li><span><strong class="small"><?= e($labels[$a['kind'] ?? ''] ?? 'CSV') ?></strong><span class="sub"><?= e(fmt_dt($x['created_at'], true)) ?> · <?= e((string) $x['actor_name']) ?> · <?= (int) ($a['rows'] ?? 0) ?> baris</span></span><?= icon('checkCircle', 'ok') ?></li>
      <?php endforeach ?>
    </ul>
    <div class="alert alert-info mt-16 mb-0"><?= icon('shield') ?><p class="small">Setiap ekspor tercatat di audit log beserta filter dan jumlah baris.</p></div>
  </aside>
</div>
<?php \App\Support\View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  (function () {
    var f = document.getElementById('expForm');
    f.addEventListener('change', function () {
      var k = f.querySelector('input[name=_kind]:checked').value;
      f.action = '/exports/' + k + '.csv';
    });
  })();
</script>
<?php \App\Support\View::end() ?>
