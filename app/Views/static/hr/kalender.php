<?php
// Halaman Kalender: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head">
    <div><ol class="crumbs"><li><a href="/hr/dashboard">Dashboard</a></li><li>Kalender</li></ol><h1>Kalender magang 2027</h1><p>Jumlah peserta unik yang sedang magang pada tiap bulan kalender.</p></div>
    <form class="actions" data-noop>
      <div class="field"><label for="y">Tahun kalender</label><select class="input" id="y"><option>2027</option><option>2026</option></select></div>
      <div class="field"><label for="d">Departemen</label><select class="input" id="d"><option>Semua departemen</option><option>IT</option><option>Keuangan</option><option>Pemasaran</option><option>SDM</option></select></div>
      <div class="field"><label for="s">Status penempatan</label><select class="input" id="s"><option>Semua</option><option>Terkonfirmasi</option><option>Belum dikonfirmasi</option></select></div>
    </form>
  </div>

  <div class="alert alert-info"><i data-ico="pie"></i><p><strong>Kuota penerimaan tahun 2027:</strong> 30 dari 60 terpakai · sisa 30. Warna kalender menunjukkan <em>intensitas aktivitas</em> — bulan yang sepi tidak berarti ada sisa kuota di bulan itu.</p></div>

  <div class="card">
    <div class="card-head">
      <div class="legend" aria-label="Legenda intensitas">
        <span><i style="background:#fff"></i>Tidak ada</span><span><i style="background:#F4F7FD"></i>Rendah</span><span><i style="background:#E3EBF8"></i>Sedang</span><span><i style="background:#CCDAF1"></i>Tinggi</span>
        <span><span class="badge badge-warning">n rencana</span> belum dikonfirmasi</span>
      </div>
      <div class="segmented" data-toggle id="view"><button type="button" data-value="grid" aria-pressed="true"><i data-ico="grid" data-cls="ico-sm"></i>Kartu</button><button type="button" data-value="list" aria-pressed="false"><i data-ico="menu" data-cls="ico-sm"></i>Daftar</button></div>
    </div>
    <div class="cal" id="cal"></div>
    <div id="calList" hidden><div class="table-wrap"><table><thead><tr><th>Bulan</th><th class="text-right">Terkonfirmasi</th><th class="text-right">Rencana belum dikonfirmasi</th></tr></thead><tbody id="calRows"></tbody></table></div></div>
  </div>

  <div class="card section" id="bulan-1">
    <div class="card-head"><div><h2>Detail Januari 2027</h2><div class="sub">Peserta yang periodenya beririsan dengan Januari 2027</div></div><span class="badge badge-brand no-dot">14 peserta</span></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Peserta</th><th>Departemen</th><th>Periode</th><th style="min-width:220px">Rentang di bulan ini</th><th>Status</th></tr></thead>
      <tbody id="detail"></tbody>
    </table></div>
  </div>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  (function () {
    var conf = [12, 14, 15, 11, 8, 6, 9, 13, 10, 5, 3, 0], plan = [2, 1, 0, 3, 2, 1, 4, 0, 1, 0, 0, 0];
    NTP.renderCalendar(document.getElementById('cal'), conf, plan);
    var months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    document.getElementById('calRows').innerHTML = months.map(function (m, i) { return '<tr><td><strong>' + m + ' 2027</strong></td><td class="text-right">' + conf[i] + '</td><td class="text-right">' + plan[i] + '</td></tr>'; }).join('');
    // Detail bulan: bar horizontal rentang tanggal (1–31 Jan)
    var det = [['Dewi Lestari', 'IT', '4 Jan – 3 Apr', 4, 31, 'pending_confirmation'], ['Eko Wijaya', 'IT', '4 Jan – 3 Apr', 4, 31, 'pending_confirmation'], ['Nina Kartika', 'Keuangan', '11 Jan – 10 Apr', 11, 31, 'scheduled'],
      ['Hadi Saputra', 'IT', '15 Sep – 14 Des 2026', 0, 0, ''], ['Indah Purnama', 'Pemasaran', '6 Okt – 5 Jan', 1, 5, 'active'], ['Joko Susilo', 'IT', '13 Okt – 12 Jan', 1, 12, 'active']].filter(function (r) { return r[4]; });
    document.getElementById('detail').innerHTML = det.map(function (r) {
      var l = (r[3] - 1) / 31 * 100, w = (r[4] - r[3] + 1) / 31 * 100;
      return '<tr><td><span class="person">' + NTP.avatar(r[0], 'sm') + '<span class="name">' + r[0] + '</span></span></td><td>' + r[1] + '</td><td class="nowrap">' + r[2] + '</td><td><div class="bt" style="height:10px;background:var(--color-neutral-soft);border-radius:999px;position:relative" title="' + r[3] + '–' + r[4] + ' Januari"><span style="position:absolute;left:' + l + '%;width:' + w + '%;top:0;bottom:0;border-radius:999px;background:var(--color-brand)"></span></div><span class="xs muted">' + r[3] + '–' + r[4] + ' Jan</span></td><td>' + NTP.badge(r[5]) + '</td></tr>';
    }).join('');
    document.addEventListener('ntp:ready', function () {
      document.getElementById('view').addEventListener('change', function (e) {
        document.getElementById('cal').hidden = e.detail !== 'grid'; document.getElementById('calList').hidden = e.detail !== 'list';
      });
    });
  })();
</script>
<?php View::end() ?>
