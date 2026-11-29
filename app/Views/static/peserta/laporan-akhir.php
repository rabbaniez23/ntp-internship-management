<?php
// Halaman Laporan akhir: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head">
    <div>
      <ol class="crumbs"><li><a href="/participant/dashboard">Dashboard</a></li><li>Laporan akhir</li></ol>
      <h1>Laporan akhir</h1>
      <p>Dibuka 17 November 2026 · tenggat <strong>7 Desember 2026, 23.59 WIB</strong></p>
    </div>
    <span data-status="not_due"></span>
  </div>

  <div class="grid grid-main">
    <div class="stack">
      <div class="card">
        <div class="empty">
          <div class="e-ico"><i data-ico="lock" data-cls="ico-lg"></i></div>
          <h3>Pengumpulan belum dibuka</h3>
          <p>Laporan akhir dapat diunggah mulai <strong>17 November 2026</strong>. Kamu akan menerima notifikasi saat pengumpulan dibuka.</p>
          <button class="btn btn-primary" disabled><i data-ico="upload"></i>Unggah laporan akhir</button>
        </div>
      </div>
      <div class="card">
        <h2>Ketentuan laporan akhir</h2>
        <ul class="ticks mt-16 mb-0">
          <li><i data-ico="checkCircle"></i><span>Format PDF, maksimal 10 MB.</span></li>
          <li><i data-ico="checkCircle"></i><span>Berisi ringkasan kegiatan, hasil kerja, dan refleksi selama magang.</span></li>
          <li><i data-ico="checkCircle"></i><span>Disetujui oleh pembimbing (Bayu Pratama). Revisi dapat diminta lebih dari sekali.</span></li>
          <li><i data-ico="checkCircle"></i><span>Persetujuan laporan akhir adalah salah satu syarat penyelesaian magang.</span></li>
        </ul>
      </div>
    </div>
    <aside class="card">
      <h3>Syarat penyelesaian</h3>
      <div class="ring mt-16" style="--p:62;margin:16px auto" role="img" aria-label="62 persen laporan mingguan disetujui"><div class="ring-in"><strong>8/13</strong><span>mingguan</span></div></div>
      <ul class="checklist">
        <li><i data-ico="clock" data-cls="wait"></i>13 laporan mingguan disetujui</li>
        <li><i data-ico="clock" data-cls="wait"></i>Laporan akhir disetujui</li>
        <li><i data-ico="clock" data-cls="wait"></i>Periode berakhir 30 Nov 2026</li>
      </ul>
    </aside>
  </div>
