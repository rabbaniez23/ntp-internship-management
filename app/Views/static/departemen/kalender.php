<?php
// Halaman Kalender departemen: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head">
    <div><ol class="crumbs"><li><a href="/department/dashboard">Dashboard</a></li><li>Kalender departemen</li></ol><h1>Kalender Departemen IT 2026</h1><p>Jumlah peserta IT yang magang pada tiap bulan.</p></div>
    <form class="actions" data-noop><div class="field"><label for="y">Tahun kalender</label><select class="input" id="y"><option>2026</option><option>2027</option></select></div></form>
  </div>
  <div class="alert alert-info"><i data-ico="pie"></i><p><strong>Kuota IT tahun 2027:</strong> 18 dari 20 terpakai · sisa 2. Kalender menunjukkan aktivitas, bukan sisa kuota.</p></div>
  <div class="card">
    <div class="legend" style="margin-bottom:16px"><span><i style="background:#fff"></i>Tidak ada</span><span><i style="background:#F4F7FD"></i>Rendah</span><span><i style="background:#E3EBF8"></i>Sedang</span><span><i style="background:#CCDAF1"></i>Tinggi</span></div>
    <div class="cal" id="cal"></div>
  </div>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">NTP.renderCalendar(document.getElementById('cal'), [1, 1, 2, 3, 3, 4, 4, 5, 6, 6, 6, 4], [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 0], { current: 10 });</script>
<?php View::end() ?>
