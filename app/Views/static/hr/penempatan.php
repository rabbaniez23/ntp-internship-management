<?php
// Halaman Penempatan: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head">
    <div><ol class="crumbs"><li><a href="/hr/dashboard">Dashboard</a></li><li>Penempatan</li></ol><h1>Penempatan</h1><p>Sahkan penerimaan kandidat yang lolos seleksi, lalu pantau konfirmasi dan status magang.</p></div>
  </div>

  <div class="tabs" role="tablist" aria-label="Status penempatan">
    <button role="tab" id="t1" aria-controls="p1" aria-selected="true">Siap disahkan <span class="count">2</span></button>
    <button role="tab" id="t2" aria-controls="p2">Penempatan berjalan <span class="count">17</span></button>
  </div>

  <div role="tabpanel" id="p1" aria-labelledby="t1">
    <div class="grid grid-side">
      <div class="card card-flush">
        <div class="card-head"><h3>Lolos seleksi</h3></div>
        <ul class="side-nav" style="padding:12px">
          <li><a href="#" aria-current="true"><span class="person" style="min-width:0"><span class="avatar sm c3" aria-hidden="true">DL</span><span><span class="name">Dewi Lestari</span><span class="sub">IT · lolos 6 Nov</span></span></span></a></li>
          <li><a href="#"><span class="person" style="min-width:0"><span class="avatar sm c2" aria-hidden="true">FN</span><span><span class="name">Fajar Nugroho</span><span class="sub">SDM · lolos 7 Nov</span></span></span></a></li>
        </ul>
      </div>

      <div class="stack">
        <form class="card" id="placeForm" novalidate>
          <div class="card-head"><div><h2>Sahkan penerimaan — Dewi Lestari</h2><div class="sub">MAG-2026-0038 · Departemen IT · keputusan akhir disetujui HR &amp; Departemen</div></div><span data-status="final_approved"></span></div>
          <div class="form-grid">
            <div class="field"><label for="ps">Tanggal mulai final <span class="req">*</span></label><input class="input" type="date" id="ps" value="2027-01-04"><div class="help">Usulan peserta: 4 Januari 2027</div></div>
            <div class="field"><label for="pe">Tanggal selesai final <span class="req">*</span></label><input class="input" type="date" id="pe" value="2027-04-03"><div class="help">Usulan peserta: 3 April 2027</div></div>
            <div class="field"><label for="pm">Pembimbing <span class="req">*</span></label><select class="input" id="pm"><option>Bayu Pratama (aktif membimbing 4)</option><option>Rahmat Hidayat (aktif membimbing 2)</option></select></div>
            <div class="field"><label for="py">Tahun kuota</label><input class="input" id="py" value="2027" readonly><div class="help">Ditentukan dari tanggal mulai.</div></div>
            <div class="field span-2"><label for="pn">Catatan untuk peserta <span class="muted small">(opsional)</span></label><textarea class="input" id="pn" style="min-height:80px"></textarea></div>
          </div>
          <div class="alert alert-success" id="durBox"><i data-ico="checkCircle"></i><p>Durasi 3 bulan kalender — memenuhi syarat minimal.</p></div>

          <h3>Pratinjau kuota tahun 2027</h3>
          <div class="grid grid-2 mt-8">
            <div class="card" style="box-shadow:none;background:var(--color-background)">
              <div class="label">Kuota global</div>
              <div style="display:flex;align-items:baseline;gap:8px"><span class="value" style="font-size:26px;font-weight:900;color:var(--color-brand)">30 → 31</span><span class="muted small">dari 60</span></div>
              <div class="meter mt-8"><span style="width:51.6%"></span></div>
            </div>
            <div class="card" style="box-shadow:none;background:var(--color-accent-soft);border-color:#F6E2B0">
              <div class="label">Kuota Departemen IT</div>
              <div style="display:flex;align-items:baseline;gap:8px"><span class="value" style="font-size:26px;font-weight:900;color:var(--color-brand)">18 → 19</span><span class="muted small">dari 20</span></div>
              <div class="meter gold mt-8"><span style="width:95%"></span></div>
            </div>
          </div>
          <p class="xs subtle mt-8"><i data-ico="info" data-cls="ico-sm"></i> Angka pratinjau dapat berubah. Kuota dipastikan saat tombol “Sahkan penerimaan” ditekan.</p>
          <hr>
          <div class="btn-row"><button type="button" class="btn btn-primary btn-lg" data-modal="confirmDlg"><i data-ico="shield"></i>Sahkan penerimaan</button></div>
        </form>
      </div>
    </div>
  </div>

  <div role="tabpanel" id="p2" aria-labelledby="t2" hidden>
    <div class="card">
      <div class="toolbar">
        <div class="field grow"><label for="q2">Cari peserta</label><div class="input-icon"><i data-ico="search"></i><input class="input" id="q2" type="search" placeholder="Nama peserta"></div></div>
        <div class="field"><label for="s2">Status</label><select class="input" id="s2"><option>Semua</option><option>Menunggu konfirmasi</option><option>Terjadwal</option><option>Aktif</option><option>Menunggu penyelesaian</option><option>Selesai</option></select></div>
        <div class="field"><label for="d2">Departemen</label><select class="input" id="d2"><option>Semua</option><option>IT</option><option>Keuangan</option><option>Pemasaran</option><option>SDM</option></select></div>
      </div>
      <div class="table-wrap" role="region" aria-label="Tabel penempatan" tabindex="0"><table>
        <thead><tr><th>Peserta</th><th>Departemen</th><th>Pembimbing</th><th>Periode</th><th>Tahun kuota</th><th>Status</th><th></th></tr></thead>
        <tbody id="plRows"></tbody>
      </table></div>
    </div>
  </div>

  <dialog class="modal" id="confirmDlg" aria-labelledby="cT">
    <form method="dialog" data-confirm="Penerimaan Dewi Lestari disahkan. Kuota IT 2027: 19/20. Menunggu konfirmasi peserta.">
      <div class="modal-head"><span class="m-ico"><i data-ico="shield"></i></span><div><h2 id="cT">Sahkan penerimaan Dewi Lestari?</h2><p>Tindakan ini memakai <strong>1 kuota global 2027</strong> dan <strong>1 kuota Departemen IT 2027</strong>. Jatah tidak kembali walaupun magang selesai.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-ico="x"></i></button></div>
      <div class="modal-body">
        <div class="kv"><span>Periode</span><span>4 Jan – 3 Apr 2027</span></div>
        <div class="kv"><span>Pembimbing</span><span>Bayu Pratama</span></div>
        <div class="kv"><span>Status setelahnya</span><span>Menunggu konfirmasi peserta</span></div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Ya, sahkan</button></div>
    </form>
  </dialog>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  (function () {
    var rows = [
      ['Eko Wijaya', 'IT', 'Bayu Pratama', '4 Jan – 3 Apr 2027', '2027', 'pending_confirmation'],
      ['Nina Kartika', 'Keuangan', 'Sinta Maharani', '11 Jan – 10 Apr 2027', '2027', 'scheduled'],
      ['Rina Maharani', 'IT', 'Bayu Pratama', '1 Sep – 30 Nov 2026', '2026', 'active'],
      ['Hadi Saputra', 'IT', 'Bayu Pratama', '15 Sep – 14 Des 2026', '2026', 'active'],
      ['Indah Purnama', 'Pemasaran', 'Nadia Rahma', '6 Okt 2026 – 5 Jan 2027', '2026', 'active'],
      ['Joko Susilo', 'IT', 'Rahmat Hidayat', '13 Okt 2026 – 12 Jan 2027', '2026', 'active'],
      ['Putri Ayu', 'SDM', 'Dimas Arya', '1 Agu – 31 Okt 2026', '2026', 'pending_completion'],
      ['Reza Fahlevi', 'Keuangan', 'Sinta Maharani', '1 Jul – 30 Sep 2026', '2026', 'completed']
    ];
    document.getElementById('plRows').innerHTML = rows.map(function (r) {
      return '<tr><td><span class="person">' + NTP.avatar(r[0], 'sm') + '<span class="name">' + r[0] + '</span></span></td><td>' + r[1] + '</td><td>' + r[2] + '</td><td class="nowrap">' + r[3] + '</td><td>' + r[4] + '</td><td>' + NTP.badge(r[5]) + '</td><td class="text-right"><button class="btn btn-ghost btn-sm">Detail</button></td></tr>';
    }).join('');
  })();
</script>
<?php View::end() ?>
