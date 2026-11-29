<?php
// Halaman Laporan bimbingan: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head"><div><ol class="crumbs"><li><a href="/department/dashboard">Dashboard</a></li><li>Laporan bimbingan</li></ol><h1>Laporan bimbingan</h1><p>Laporan dari peserta yang kamu bimbing. Hanya pembimbing yang dapat menyetujui laporan.</p></div></div>
  <div class="card">
    <div class="tabs" role="tablist" aria-label="Laporan">
      <button role="tab" id="t1" aria-controls="p1" aria-selected="true">Menunggu review <span class="count">3</span></button>
      <button role="tab" id="t2" aria-controls="p2">Semua laporan</button>
    </div>
    <div role="tabpanel" id="p1" aria-labelledby="t1">
      <div class="table-wrap" role="region" aria-label="Antrean review" tabindex="0"><table>
        <caption class="sr-only">Antrean review laporan</caption>
        <thead><tr><th>Peserta</th><th>Laporan</th><th>Dikirim</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <tr><td><a class="person" href="/department/reports/review"><span class="avatar sm c3" aria-hidden="true">RM</span><span class="name">Rina Maharani</span></a></td><td>Mingguan · Minggu ke-10 <span class="sub">v1 · 3–9 Nov 2026</span></td><td class="nowrap">9 Nov 2026, 21.40</td><td><span data-status="submitted"></span></td><td class="text-right"><a class="btn btn-primary btn-sm" href="/department/reports/review">Review</a></td></tr>
          <tr><td><a class="person" href="/department/reports/review"><span class="avatar sm c5" aria-hidden="true">HS</span><span class="name">Hadi Saputra</span></a></td><td>Mingguan · Minggu ke-7 <span class="sub">v1 · 27 Okt – 2 Nov 2026</span></td><td class="nowrap">2 Nov 2026, 18.05</td><td><span data-status="submitted"></span></td><td class="text-right"><a class="btn btn-primary btn-sm" href="/department/reports/review">Review</a></td></tr>
          <tr><td><a class="person" href="/department/reports/review"><span class="avatar sm c1" aria-hidden="true">JS</span><span class="name">Joko Susilo</span></a></td><td>Mingguan · Minggu ke-4 <span class="sub">v2 · revisi</span></td><td class="nowrap">1 Nov 2026, 10.05</td><td><span data-status="submitted"></span> <span data-status="late"></span></td><td class="text-right"><a class="btn btn-primary btn-sm" href="/department/reports/review">Review</a></td></tr>
        </tbody>
      </table></div>
    </div>
    <div role="tabpanel" id="p2" aria-labelledby="t2" hidden>
      <div class="table-wrap"><table>
        <thead><tr><th>Peserta</th><th>Laporan</th><th>Status</th><th>Direview</th></tr></thead>
        <tbody>
          <tr><td><strong>Rina Maharani</strong></td><td>Minggu ke-9 · v1</td><td><span data-status="revision_requested"></span></td><td>6 Nov 2026</td></tr>
          <tr><td><strong>Rina Maharani</strong></td><td>Minggu ke-8 · v1</td><td><span data-status="approved"></span></td><td>29 Okt 2026</td></tr>
          <tr><td><strong>Hadi Saputra</strong></td><td>Minggu ke-6 · v1</td><td><span data-status="approved"></span></td><td>27 Okt 2026</td></tr>
        </tbody>
      </table></div>
    </div>
  </div>
