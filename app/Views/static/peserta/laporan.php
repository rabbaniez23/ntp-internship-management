<?php
// Halaman Laporan mingguan: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head">
    <div>
      <ol class="crumbs"><li><a href="/participant/dashboard">Dashboard</a></li><li>Laporan mingguan</li></ol>
      <h1>Laporan mingguan</h1>
      <p>Periode magang 1 September – 30 November 2026 · 13 minggu · pembimbing Bayu Pratama</p>
    </div>
    <div class="actions"><a class="btn btn-primary" href="/participant/reports/weekly"><i data-ico="upload"></i>Unggah laporan minggu ini</a></div>
  </div>

  <div class="grid grid-4">
    <div class="card stat"><div class="stat-top"><div><div class="label">Disetujui</div><div class="value">8</div></div><span class="stat-ico green"><i data-ico="checkCircle"></i></span></div><div class="ctx">dari 13 minggu</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Menunggu review</div><div class="value">1</div></div><span class="stat-ico"><i data-ico="hourglass"></i></span></div><div class="ctx">Minggu ke-10</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Perlu revisi</div><div class="value">1</div></div><span class="stat-ico gold"><i data-ico="edit"></i></span></div><div class="ctx">Minggu ke-9</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Terlambat</div><div class="value">1</div></div><span class="stat-ico red"><i data-ico="alert"></i></span></div><div class="ctx">Minggu ke-3 (tetap disetujui)</div></div>
  </div>

  <div class="card section">
    <div class="toolbar">
      <div class="segmented" data-toggle id="filter">
        <button type="button" data-value="all" aria-pressed="true">Semua <span class="count">13</span></button>
        <button type="button" data-value="action" aria-pressed="false">Perlu tindakan <span class="count">2</span></button>
        <button type="button" data-value="approved" aria-pressed="false">Disetujui <span class="count">8</span></button>
      </div>
    </div>
    <div class="table-wrap" role="region" aria-label="Daftar laporan mingguan" tabindex="0">
      <table>
        <caption class="sr-only">Daftar laporan mingguan</caption>
        <thead><tr><th>Minggu</th><th>Rentang tanggal</th><th>Tenggat</th><th>Dikirim</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
        <tbody id="rows"></tbody>
      </table>
    </div>
  </div>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  (function () {
    // Minggu ke-n: 1 Sep 2026 + 7(n-1); tenggat = hari setelah minggu berakhir 23.59 WIB.
    var st = ['approved', 'approved', 'approved', 'approved', 'approved', 'approved', 'approved', 'approved', 'revision_requested', 'submitted', 'draft', 'not_due', 'not_due'];
    var sent = ['8 Sep', '15 Sep', '24 Sep', '29 Sep', '6 Okt', '13 Okt', '20 Okt', '27 Okt', '3 Nov', '9 Nov', '—', '—', '—'];
    var fmt = function (d) { return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' }); };
    var data = st.map(function (s, i) {
      var a = new Date(2026, 8, 1 + 7 * i), b = new Date(2026, 8, 7 + 7 * i), dl = new Date(2026, 8, 8 + 7 * i);
      return { n: i + 1, range: fmt(a) + ' – ' + fmt(b) + ' 2026', due: fmt(dl) + ', 23.59', sent: sent[i], s: s, late: i === 2, cur: i === 10 };
    });
    var act = {
      approved: '<a class="btn btn-link btn-sm" href="/participant/reports/weekly">Lihat</a>',
      revision_requested: '<a class="btn btn-primary btn-sm" href="/participant/reports/weekly">' + NTP.icon('edit', 'ico-sm') + 'Perbaiki</a>',
      submitted: '<a class="btn btn-link btn-sm" href="/participant/reports/weekly">Lihat</a>',
      draft: '<a class="btn btn-primary btn-sm" href="/participant/reports/weekly">' + NTP.icon('upload', 'ico-sm') + 'Unggah</a>',
      not_due: '<span class="xs subtle">Belum dibuka</span>'
    };
    function render(f) {
      document.getElementById('rows').innerHTML = data.filter(function (r) {
        return f === 'all' || (f === 'approved' && r.s === 'approved') || (f === 'action' && (r.s === 'revision_requested' || r.s === 'draft'));
      }).map(function (r) {
        return '<tr' + (r.cur ? ' style="background:var(--color-accent-soft)"' : '') + '><td><strong>Minggu ke-' + r.n + '</strong>' + (r.cur ? ' <span class="badge badge-brand no-dot">Minggu ini</span>' : '') + '</td><td>' + r.range + '</td><td class="nowrap">' + r.due + ' WIB</td><td>' + r.sent + '</td><td>' + NTP.badge(r.s === 'draft' ? 'draft' : r.s) + (r.late ? ' ' + NTP.badge('late') : '') + '</td><td class="text-right">' + act[r.s] + '</td></tr>';
      }).join('');
    }
    render('all');
    document.addEventListener('ntp:ready', function () {
      document.getElementById('filter').addEventListener('change', function (e) { render(e.detail); });
    });
  })();
</script>
<?php View::end() ?>
