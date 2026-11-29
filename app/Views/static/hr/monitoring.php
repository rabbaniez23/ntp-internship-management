<?php
// Halaman Monitoring laporan: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head">
    <div><ol class="crumbs"><li><a href="/hr/dashboard">Dashboard</a></li><li>Monitoring laporan</li></ol><h1>Monitoring laporan</h1><p>Pantau kelengkapan laporan peserta aktif. Persetujuan laporan tetap dilakukan oleh pembimbing.</p></div>
    <div class="actions"><a class="btn btn-ghost" href="/hr/export"><i data-ico="download"></i>Ekspor</a></div>
  </div>

  <div class="grid grid-4">
    <div class="card stat"><div class="stat-top"><div><div class="label">Peserta aktif</div><div class="value">14</div></div><span class="stat-ico"><i data-ico="users"></i></span></div><div class="ctx">per 10 Nov 2026</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Menunggu review pembimbing</div><div class="value">6</div></div><span class="stat-ico"><i data-ico="hourglass"></i></span></div><div class="ctx">rata-rata 1,8 hari</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Perlu revisi</div><div class="value">3</div></div><span class="stat-ico gold"><i data-ico="edit"></i></span></div><div class="ctx">oleh peserta</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Belum dikirim (lewat tenggat)</div><div class="value">2</div></div><span class="stat-ico red"><i data-ico="alert"></i></span></div><div class="ctx">perlu ditindaklanjuti</div></div>
  </div>

  <div class="card section">
    <form class="toolbar" data-noop>
      <div class="field grow"><label for="q">Cari peserta</label><div class="input-icon"><i data-ico="search"></i><input class="input" id="q" type="search" placeholder="Nama peserta"></div></div>
      <div class="field"><label for="d">Departemen</label><select class="input" id="d"><option>Semua</option><option>IT</option><option>Keuangan</option><option>Pemasaran</option><option>SDM</option></select></div>
      <div class="field"><label for="p">Pembimbing</label><select class="input" id="p"><option>Semua</option><option>Bayu Pratama</option><option>Rahmat Hidayat</option><option>Nadia Rahma</option></select></div>
      <div class="field"><label for="j">Jenis</label><select class="input" id="j"><option>Semua</option><option>Mingguan</option><option>Akhir</option></select></div>
      <div class="field" style="min-width:auto;flex:0"><span class="label">&nbsp;</span><label class="check" style="min-height:46px;align-items:center"><input type="checkbox"> Hanya terlambat</label></div>
    </form>
    <div class="table-wrap" role="region" aria-label="Progres laporan peserta" tabindex="0"><table>
      <thead><tr><th>Peserta</th><th>Departemen · pembimbing</th><th style="min-width:200px">Progres mingguan</th><th>Laporan terbaru</th><th>Status</th><th></th></tr></thead>
      <tbody id="rows"></tbody>
    </table></div>
    <div class="pagination"><span>Menampilkan 6 dari 14 peserta aktif</span><div class="pager"><button disabled aria-label="Sebelumnya">‹</button><button aria-current="page">1</button><button>2</button><button aria-label="Berikutnya">›</button></div></div>
  </div>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  (function () {
    var rows = [
      ['Hadi Saputra', 'IT', 'Bayu Pratama', 6, 13, 'Minggu ke-8', 'late', 'Belum dikirim · terlambat 2 hari'],
      ['Joko Susilo', 'IT', 'Rahmat Hidayat', 3, 13, 'Minggu ke-4', 'submitted', 'Terlambat 1 hari'],
      ['Indah Purnama', 'Pemasaran', 'Nadia Rahma', 4, 13, 'Minggu ke-5', 'revision_requested', ''],
      ['Rina Maharani', 'IT', 'Bayu Pratama', 8, 13, 'Minggu ke-10', 'submitted', ''],
      ['Putri Ayu', 'SDM', 'Dimas Arya', 13, 13, 'Laporan akhir', 'submitted', 'Menunggu penyelesaian'],
      ['Agus Salim', 'Keuangan', 'Sinta Maharani', 10, 13, 'Minggu ke-11', 'approved', '']
    ];
    document.getElementById('rows').innerHTML = rows.map(function (r) {
      var p = Math.round(r[3] / r[4] * 100);
      return '<tr><td><span class="person">' + NTP.avatar(r[0], 'sm') + '<span class="name">' + r[0] + '</span></span></td><td>' + r[1] + '<span class="sub">' + r[2] + '</span></td>' +
        '<td><div style="display:flex;align-items:center;gap:10px"><div class="meter green" style="flex:1" title="' + r[3] + ' dari ' + r[4] + ' disetujui"><span style="width:' + p + '%"></span></div><span class="xs muted nowrap">' + r[3] + '/' + r[4] + '</span></div></td>' +
        '<td>' + r[5] + (r[7] ? '<span class="sub">' + r[7] + '</span>' : '') + '</td><td>' + NTP.badge(r[6]) + '</td><td class="text-right"><button class="btn btn-ghost btn-sm" data-toast="Membuka riwayat laporan.">Riwayat</button></td></tr>';
    }).join('');
  })();
</script>
<?php View::end() ?>
