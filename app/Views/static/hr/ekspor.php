<?php
// Halaman Ekspor CSV: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head"><div><ol class="crumbs"><li><a href="/hr/dashboard">Dashboard</a></li><li>Ekspor CSV</li></ol><h1>Ekspor CSV</h1><p>Unduh data sesuai filter. Catatan internal tidak disertakan secara default.</p></div></div>

  <div class="grid grid-main">
    <form class="card" id="expForm">
      <h2>1. Pilih jenis data</h2>
      <div class="radio-cards mt-16" role="radiogroup" aria-label="Jenis data">
        <label class="radio-card"><input type="radio" name="t" value="lamaran" checked><i data-ico="file" data-cls="ico-lg"></i><strong>Lamaran</strong><span class="xs muted">Status, departemen, tanggal</span></label>
        <label class="radio-card"><input type="radio" name="t" value="penempatan"><i data-ico="briefcase" data-cls="ico-lg"></i><strong>Penempatan</strong><span class="xs muted">Periode, pembimbing, kuota</span></label>
        <label class="radio-card"><input type="radio" name="t" value="laporan"><i data-ico="clipboard" data-cls="ico-lg"></i><strong>Laporan</strong><span class="xs muted">Progres &amp; keterlambatan</span></label>
        <label class="radio-card"><input type="radio" name="t" value="kuota"><i data-ico="pie" data-cls="ico-lg"></i><strong>Kuota</strong><span class="xs muted">Alokasi &amp; pemakaian</span></label>
      </div>
      <h2 class="mt-32">2. Filter</h2>
      <div class="form-grid mt-16">
        <div class="field"><label for="f1">Tahun kuota</label><select class="input" id="f1"><option>2027</option><option>2026</option></select></div>
        <div class="field"><label for="f2">Departemen</label><select class="input" id="f2"><option>Semua</option><option>IT</option><option>Keuangan</option><option>Pemasaran</option><option>SDM</option></select></div>
        <div class="field"><label for="f3">Diajukan dari</label><input class="input" type="date" id="f3" value="2026-09-01"></div>
        <div class="field"><label for="f4">Sampai</label><input class="input" type="date" id="f4" value="2026-11-10"></div>
      </div>
      <h2 class="mt-16">3. Opsi</h2>
      <div class="field mt-16"><label class="check"><input type="checkbox"> Sertakan catatan internal <span class="muted small">(khusus HR pengelola, tercatat di audit)</span></label></div>
      <div class="field"><label class="check"><input type="checkbox" checked> Gunakan pemisah titik koma (;) untuk Excel Indonesia</label></div>
      <hr>
      <div class="btn-row"><button class="btn btn-primary btn-lg" type="submit"><i data-ico="download"></i>Unduh CSV</button><span class="small muted" id="est">Perkiraan 14 baris</span></div>
    </form>
    <aside class="card">
      <h3>Ekspor terakhir</h3>
      <ul class="list mt-8">
        <li><span><strong class="small">lamaran_2027_semua.csv</strong><span class="sub">8 Nov 2026 · Admin HR · 41 baris</span></span><i data-ico="checkCircle" data-cls="ok"></i></li>
        <li><span><strong class="small">penempatan_2026_IT.csv</strong><span class="sub">1 Nov 2026 · Admin HR · 12 baris</span></span><i data-ico="checkCircle" data-cls="ok"></i></li>
      </ul>
      <div class="alert alert-info mt-16 mb-0"><i data-ico="shield"></i><p class="small">Setiap ekspor tercatat di audit log beserta filter yang digunakan.</p></div>
    </aside>
  </div>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  // CSV dibuat di browser dari data contoh. Di backend, CSV dibuat server dengan pemeriksaan izin.
  document.getElementById('expForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var rows = [['no_lamaran', 'nama', 'departemen', 'status', 'diajukan'],
      ['MAG-2026-0051', 'Budi Santoso', 'Keuangan', 'submitted', '2026-11-08'],
      ['MAG-2026-0049', 'Sari Anggraini', 'IT', 'under_review', '2026-11-06'],
      ['MAG-2026-0042', 'Rina Maharani', 'IT', 'meeting_scheduled', '2026-10-27']];
    var csv = '﻿' + rows.map(function (r) { return r.join(';'); }).join('\r\n');
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    a.download = 'lamaran_2027.csv'; document.body.appendChild(a); a.click(); a.remove();
    NTP.toast('CSV berhasil diunduh.');
  });
</script>
<?php View::end() ?>
