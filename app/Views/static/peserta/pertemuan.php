<?php
// Halaman Jadwal pertemuan: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head">
    <div>
      <ol class="crumbs"><li><a href="/participant/dashboard">Dashboard</a></li><li>Jadwal pertemuan</li></ol>
      <h1>Jadwal pertemuan</h1>
      <p>Seluruh waktu ditampilkan dalam WIB.</p>
    </div>
  </div>

  <div class="grid grid-main">
    <div class="stack">
      <div class="card">
        <div class="card-head"><h2>Pertemuan mendatang</h2><span data-status="scheduled"></span></div>
        <div class="meeting">
          <div class="date-tile"><div class="mo">Nov</div><div class="dy">17</div><div class="wk">Selasa</div></div>
          <div class="m-body">
            <h3 class="mb-0">Pertemuan seleksi — Departemen IT</h3>
            <div class="m-meta">
              <span><i data-ico="clock" data-cls="ico-sm"></i>09.00 – 10.00 WIB</span>
              <span><i data-ico="video" data-cls="ico-sm"></i>Daring · Google Meet</span>
              <span><i data-ico="refresh" data-cls="ico-sm"></i>Jadwal versi 1</span>
            </div>
            <div class="alert alert-warning mb-0" style="margin-top:4px"><i data-ico="info"></i><p>Kamu belum mengonfirmasi kehadiran.</p></div>
          </div>
        </div>
        <hr>
        <h3>Peserta rapat</h3>
        <ul class="list">
          <li><span class="person"><span class="avatar sm c1" aria-hidden="true">AH</span><span><span class="name">Admin HR</span><span class="sub">HR · penyelenggara</span></span></span><span data-status="confirmed"></span></li>
          <li><span class="person"><span class="avatar sm c2" aria-hidden="true">BP</span><span><span class="name">Bayu Pratama</span><span class="sub">Departemen IT</span></span></span><span data-status="confirmed"></span></li>
          <li><span class="person"><span class="avatar sm c3" aria-hidden="true">RM</span><span><span class="name">Rina Maharani (kamu)</span><span class="sub">Peserta</span></span></span><span data-status="pending"></span></li>
        </ul>
        <hr>
        <h3>Tautan &amp; catatan</h3>
        <div class="kv"><span>Tautan rapat</span><span><a href="#">meet.google.com/ntp-mgng-017</a></span></div>
        <div class="kv"><span>Persiapan</span><span>Siapkan portofolio dan kamera aktif</span></div>
        <div class="btn-row mt-24">
          <button class="btn btn-primary" data-toast="Kehadiran dikonfirmasi."><i data-ico="check"></i>Konfirmasi hadir</button>
          <button class="btn btn-ghost" data-modal="reschedDlg"><i data-ico="refresh"></i>Minta jadwal lain</button>
        </div>
      </div>
    </div>

    <aside class="stack">
      <div class="card">
        <h3>Riwayat pertemuan</h3>
        <div class="empty" style="padding:24px 8px">
          <div class="e-ico"><i data-ico="calendar" data-cls="ico-lg"></i></div>
          <h4>Belum ada riwayat</h4>
          <p class="small">Pertemuan yang sudah selesai akan tampil di sini.</p>
        </div>
      </div>
      <div class="card">
        <h3>Ketentuan</h3>
        <ul class="ticks small" style="margin:12px 0 0">
          <li><i data-ico="info"></i><span>Jika jadwal diubah, semua konfirmasi kehadiran akan direset dan perlu dikonfirmasi ulang.</span></li>
          <li><i data-ico="info"></i><span>Keputusan akhir diberikan setelah pertemuan dinyatakan selesai.</span></li>
        </ul>
      </div>
    </aside>
  </div>

  <dialog class="modal" id="reschedDlg" aria-labelledby="rsTitle">
    <form method="dialog" data-confirm="Permintaan jadwal lain terkirim ke HR.">
      <div class="modal-head"><span class="m-ico"><i data-ico="refresh"></i></span><div><h2 id="rsTitle">Minta jadwal lain</h2><p>HR akan meninjau permintaanmu dan mengirim jadwal baru.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-ico="x"></i></button></div>
      <div class="modal-body">
        <div class="field"><label for="rsReason">Alasan <span class="req">*</span></label><textarea class="input" id="rsReason" data-required placeholder="Contoh: bentrok dengan ujian akhir semester."></textarea><div class="error-text"></div></div>
        <div class="form-grid">
          <div class="field mb-0"><label for="rsDate">Usulan tanggal</label><input class="input" type="date" id="rsDate" value="2026-11-19"></div>
          <div class="field mb-0"><label for="rsTime">Usulan jam (WIB)</label><input class="input" type="time" id="rsTime" value="13:00"></div>
        </div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Kirim permintaan</button></div>
    </form>
  </dialog>
