<?php
// Halaman Pertemuan saya: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head"><div><ol class="crumbs"><li><a href="/department/dashboard">Dashboard</a></li><li>Pertemuan saya</li></ol><h1>Pertemuan saya</h1><p>Pertemuan yang melibatkan akunmu atau Departemen IT. Jadwal diatur oleh HR.</p></div></div>
  <div class="grid grid-2">
    <div class="card">
      <div class="meeting">
        <div class="date-tile"><div class="mo">Nov</div><div class="dy">17</div><div class="wk">Selasa</div></div>
        <div class="m-body">
          <h3 class="mb-0">Rina Maharani</h3>
          <div class="m-meta"><span><i data-ico="clock" data-cls="ico-sm"></i>09.00 – 10.00 WIB</span><span><i data-ico="video" data-cls="ico-sm"></i>Daring</span></div>
          <div class="small">Respons kamu: <span data-status="confirmed"></span></div>
          <div class="btn-row mt-16"><a class="btn btn-ghost btn-sm" href="/department/applications">Lihat kandidat</a><button class="btn btn-ghost btn-sm" data-toast="Permintaan jadwal lain dikirim ke HR.">Minta jadwal lain</button></div>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="meeting">
        <div class="date-tile"><div class="mo">Nov</div><div class="dy">18</div><div class="wk">Rabu</div></div>
        <div class="m-body">
          <h3 class="mb-0">Maya Putri</h3>
          <div class="m-meta"><span><i data-ico="clock" data-cls="ico-sm"></i>14.00 – 15.00 WIB</span><span><i data-ico="pin" data-cls="ico-sm"></i>Ruang Rapat 1</span></div>
          <div class="small">Respons kamu: <span data-status="pending"></span></div>
          <div class="btn-row mt-16"><button class="btn btn-primary btn-sm" data-toast="Kehadiran dikonfirmasi."><i data-ico="check" data-cls="ico-sm"></i>Konfirmasi hadir</button><button class="btn btn-ghost btn-sm" data-toast="Permintaan jadwal lain dikirim ke HR.">Minta jadwal lain</button></div>
        </div>
      </div>
    </div>
  </div>
