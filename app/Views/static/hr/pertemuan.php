<?php
// Halaman Pertemuan: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head">
    <div><ol class="crumbs"><li><a href="/hr/dashboard">Dashboard</a></li><li>Pertemuan</li></ol><h1>Pertemuan</h1><p>Jadwal pertemuan seleksi dengan peserta dan departemen. Waktu dalam WIB.</p></div>
    <div class="actions"><button class="btn btn-primary" data-modal="newDlg"><i data-ico="plus"></i>Jadwalkan pertemuan</button></div>
  </div>

  <div class="grid grid-4">
    <div class="card stat"><div class="stat-top"><div><div class="label">Minggu ini</div><div class="value">4</div></div><span class="stat-ico"><i data-ico="calendar"></i></span></div><div class="ctx">10 – 16 Nov 2026</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Belum dikonfirmasi</div><div class="value">2</div></div><span class="stat-ico gold"><i data-ico="hourglass"></i></span></div><div class="ctx">oleh peserta/departemen</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Minta jadwal lain</div><div class="value">1</div></div><span class="stat-ico red"><i data-ico="refresh"></i></span></div><div class="ctx">perlu dijadwal ulang</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Selesai bulan ini</div><div class="value">6</div></div><span class="stat-ico green"><i data-ico="checkCircle"></i></span></div><div class="ctx">menunggu keputusan akhir: 2</div></div>
  </div>

  <div class="card section">
    <div class="tabs" role="tablist" aria-label="Pertemuan">
      <button role="tab" id="t1" aria-controls="p1" aria-selected="true">Mendatang <span class="count">5</span></button>
      <button role="tab" id="t2" aria-controls="p2">Perlu tindak lanjut <span class="count">3</span></button>
      <button role="tab" id="t3" aria-controls="p3">Riwayat</button>
    </div>
    <div role="tabpanel" id="p1" aria-labelledby="t1"><ul class="list" id="upcoming"></ul></div>
    <div role="tabpanel" id="p2" aria-labelledby="t2" hidden>
      <ul class="list"></ul>
    </div>
    <div role="tabpanel" id="p3" aria-labelledby="t3" hidden>
      <div class="table-wrap"><table>
        <thead><tr><th>Tanggal</th><th>Kandidat</th><th>Departemen</th><th>Hasil</th><th></th></tr></thead>
        <tbody>
          <tr><td>6 Nov 2026, 10.00</td><td><strong>Gita Permata</strong></td><td>Keuangan</td><td><span data-status="completed"></span></td><td class="text-right"><a class="btn btn-link btn-sm" href="/hr/applications">Keputusan akhir</a></td></tr>
          <tr><td>4 Nov 2026, 14.00</td><td><strong>Dewi Lestari</strong></td><td>IT</td><td><span data-status="completed"></span></td><td class="text-right"><a class="btn btn-link btn-sm" href="/hr/applications">Lihat</a></td></tr>
          <tr><td>3 Nov 2026, 09.00</td><td><strong>Galih Prakoso</strong></td><td>Keuangan</td><td><span data-status="no_show"></span></td><td class="text-right"><a class="btn btn-link btn-sm" href="/hr/applications">Lihat</a></td></tr>
        </tbody>
      </table></div>
    </div>
  </div>

  <dialog class="modal" id="newDlg" aria-labelledby="nT">
    <form method="dialog" data-confirm="Pertemuan dijadwalkan. Undangan dikirim ke peserta dan departemen.">
      <div class="modal-head"><span class="m-ico"><i data-ico="calendar"></i></span><div><h2 id="nT">Jadwalkan pertemuan</h2><p>Hanya untuk lamaran dengan berkas yang sudah disetujui kedua pihak.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-ico="x"></i></button></div>
      <div class="modal-body">
        <div class="field"><label for="nApp">Lamaran</label><select class="input" id="nApp"><option>MAG-2026-0044 · Maya Putri · IT</option></select><div class="help">Lamaran lain belum memenuhi syarat.</div></div>
        <div class="form-grid">
          <div class="field"><label for="nDate">Tanggal</label><input class="input" type="date" id="nDate" value="2026-11-19"></div>
          <div class="field"><label for="nTime">Jam mulai (WIB)</label><input class="input" type="time" id="nTime" value="10:00"></div>
          <div class="field"><label for="nDur">Durasi</label><select class="input" id="nDur"><option>30 menit</option><option selected>60 menit</option><option>90 menit</option></select></div>
          <div class="field"><label for="nMode">Mode</label><select class="input" id="nMode"><option>Daring</option><option>Luring</option></select></div>
        </div>
        <div class="field"><label for="nLoc">Tautan / lokasi</label><input class="input" id="nLoc" placeholder="meet.google.com/… atau Ruang Rapat 2"></div>
        <div class="alert alert-success mb-0"><i data-ico="checkCircle"></i><p>Tidak ada bentrok jadwal untuk HR, Bayu Pratama, dan peserta pada waktu ini.</p></div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Jadwalkan</button></div>
    </form>
  </dialog>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  (function () {
    var up = [
      ['12', 'Kam', 'Gita Permata', 'Keuangan', '13.30 – 14.30', 'pin', 'Ruang Rapat 2', [1, 1, 1]],
      ['13', 'Jum', 'Kartika Sari', 'Pemasaran', '10.00 – 11.00', 'video', 'Daring', [1, 1, 0]],
      ['16', 'Sen', 'Lukman Hakim', 'SDM', '09.00 – 10.00', 'video', 'Daring', [1, 2, 1]],
      ['17', 'Sel', 'Rina Maharani', 'IT', '09.00 – 10.00', 'video', 'Daring', [1, 1, 0]],
      ['18', 'Rab', 'Maya Putri', 'IT', '14.00 – 15.00', 'pin', 'Ruang Rapat 1', [1, 0, 0]]
    ];
    var resp = function (v) { return v === 1 ? NTP.badge('confirmed') : v === 2 ? NTP.badge('reschedule_requested') : NTP.badge('pending'); };
    document.getElementById('upcoming').innerHTML = up.map(function (m) {
      return '<li><div class="meeting" style="flex:1;min-width:260px"><div class="date-tile"><div class="mo">Nov</div><div class="dy">' + m[0] + '</div><div class="wk">' + m[1] + '</div></div><div class="m-body"><strong>' + m[2] + '</strong> <span class="muted">· ' + m[3] + '</span><div class="m-meta"><span>' + NTP.icon('clock', 'ico-sm') + m[4] + ' WIB</span><span>' + NTP.icon(m[5], 'ico-sm') + m[6] + '</span></div>' +
        '<div class="small" style="display:flex;flex-wrap:wrap;gap:8px 16px"><span>HR ' + resp(m[7][0]) + '</span><span>Dept ' + resp(m[7][1]) + '</span><span>Peserta ' + resp(m[7][2]) + '</span></div></div></div>' +
        '<div class="btn-row"><button class="btn btn-ghost btn-sm" data-toast="Jadwal ulang: semua respons kehadiran akan direset.">' + NTP.icon('refresh', 'ico-sm') + 'Jadwal ulang</button><button class="btn btn-secondary btn-sm" data-toast="Pertemuan ditandai selesai.">Tandai selesai</button></div></li>';
    }).join('');
    document.querySelector('#p2 .list').innerHTML =
      '<li><span class="person">' + NTP.avatar('Lukman Hakim') + '<span><span class="name">Lukman Hakim</span><span class="sub">Departemen SDM meminta jadwal lain · 16 Nov</span></span></span><button class="btn btn-primary btn-sm" data-modal="newDlg">Jadwalkan ulang</button></li>' +
      '<li><span class="person">' + NTP.avatar('Gita Permata') + '<span><span class="name">Gita Permata</span><span class="sub">Pertemuan selesai 6 Nov · menunggu keputusan Departemen Keuangan</span></span></span>' + NTP.badge('awaiting_final_decision') + '</li>' +
      '<li><span class="person">' + NTP.avatar('Galih Prakoso') + '<span><span class="name">Galih Prakoso</span><span class="sub">Tidak hadir 3 Nov · tentukan tindak lanjut</span></span></span>' + NTP.badge('no_show') + '</li>';
  })();
</script>
<?php View::end() ?>
