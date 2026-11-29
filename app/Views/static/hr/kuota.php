<?php
// Halaman Kuota tahunan: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head">
    <div><ol class="crumbs"><li><a href="/hr/dashboard">Dashboard</a></li><li>Kuota tahunan</li></ol><h1>Kuota tahunan 2027</h1><p>Kuota adalah jumlah <strong>penerimaan per tahun</strong>, bukan kapasitas peserta aktif bersamaan. Peserta yang selesai tetap dihitung.</p></div>
    <div class="actions">
      <div class="field"><label for="y">Tahun kuota</label><select class="input" id="y"><option>2027</option><option>2026</option></select></div>
      <button class="btn btn-ghost" data-modal="globalDlg"><i data-ico="edit"></i>Ubah kapasitas global</button>
    </div>
  </div>

  <div class="grid grid-4">
    <div class="card stat"><div class="stat-top"><div><div class="label">Kapasitas global 2027</div><div class="value">60</div></div><span class="stat-ico"><i data-ico="pie"></i></span></div><div class="ctx">diubah terakhir 2 Okt 2026</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Teralokasi ke departemen</div><div class="value">55</div></div><span class="stat-ico"><i data-ico="layers"></i></span></div><div class="meter"><span style="width:91.7%"></span></div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Belum dialokasikan</div><div class="value">5</div></div><span class="stat-ico gold"><i data-ico="hourglass"></i></span></div><div class="ctx">60 − 55</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Terpakai</div><div class="value">30</div></div><span class="stat-ico green"><i data-ico="checkCircle"></i></span></div><div class="ctx">dihitung saat penempatan disahkan</div></div>
  </div>

  <div class="card section">
    <div class="card-head"><div><h2>Alokasi per departemen</h2><div class="sub">Kuota global dan departemen diperiksa bersama saat penempatan disahkan.</div></div><button class="btn btn-primary" data-modal="adjDlg"><i data-ico="sliders"></i>Sesuaikan alokasi</button></div>
    <div class="table-wrap" role="region" aria-label="Tabel alokasi kuota" tabindex="0">
      <table>
        <caption class="sr-only">Alokasi kuota departemen tahun 2027</caption>
        <thead><tr><th>Departemen</th><th class="text-right">Alokasi</th><th class="text-right">Terpakai</th><th class="text-right">Sisa</th><th style="min-width:200px">Pemakaian</th><th>Catatan</th></tr></thead>
        <tbody id="rows"></tbody>
        <tfoot><tr><th scope="row">Total</th><th class="text-right">55</th><th class="text-right">30</th><th class="text-right">25</th><th colspan="2" class="xs" style="text-transform:none;letter-spacing:0">+ 5 belum dialokasikan</th></tr></tfoot>
      </table>
    </div>
    <p class="xs subtle mt-16"><i data-ico="lock" data-cls="ico-sm"></i> Angka “terpakai” dihitung otomatis dari penempatan yang disahkan dan tidak dapat diedit manual.</p>
  </div>

  <div class="card section">
    <div class="card-head"><h2>Riwayat penyesuaian</h2></div>
    <ol class="timeline">
      <li class="done"><span class="pt"><i data-ico="check"></i></span><div class="t">Alokasi IT 18 → 20</div><div class="d">2 Oktober 2026 · Admin HR</div><div class="quote">“Penambahan proyek digitalisasi internal.”</div></li>
      <li class="done"><span class="pt"><i data-ico="check"></i></span><div class="t">Kapasitas global ditetapkan 60</div><div class="d">1 September 2026 · Admin HR</div><div class="quote">“Pembukaan tahun kuota 2027.”</div></li>
    </ol>
  </div>

  <dialog class="modal" id="adjDlg" aria-labelledby="aT">
    <form method="dialog" data-confirm="Alokasi kuota diperbarui dan tercatat di audit.">
      <div class="modal-head"><span class="m-ico"><i data-ico="sliders"></i></span><div><h2 id="aT">Sesuaikan alokasi 2027</h2><p>Alokasi tidak boleh lebih kecil dari jumlah yang sudah terpakai.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-ico="x"></i></button></div>
      <div class="modal-body">
        <div class="form-grid">
          <div class="field"><label for="a1">IT <span class="xs muted">(terpakai 18)</span></label><input class="input" type="number" id="a1" min="18" value="20"></div>
          <div class="field"><label for="a2">Keuangan <span class="xs muted">(terpakai 5)</span></label><input class="input" type="number" id="a2" min="5" value="12"></div>
          <div class="field"><label for="a3">Pemasaran <span class="xs muted">(terpakai 4)</span></label><input class="input" type="number" id="a3" min="4" value="13"></div>
          <div class="field"><label for="a4">SDM <span class="xs muted">(terpakai 3)</span></label><input class="input" type="number" id="a4" min="3" value="10"></div>
        </div>
        <div class="alert alert-info" id="sumBox"></div>
        <div class="field mb-0"><label for="aR">Alasan penyesuaian <span class="req">*</span></label><textarea class="input" id="aR" data-required></textarea><div class="error-text"></div></div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary" id="adjSave">Simpan penyesuaian</button></div>
    </form>
  </dialog>
  <dialog class="modal" id="globalDlg" aria-labelledby="gT">
    <form method="dialog" data-confirm="Kapasitas global 2027 diperbarui.">
      <div class="modal-head"><span class="m-ico"><i data-ico="pie"></i></span><div><h2 id="gT">Ubah kapasitas global 2027</h2><p>Tidak boleh lebih kecil dari total alokasi departemen (55).</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-ico="x"></i></button></div>
      <div class="modal-body">
        <div class="field"><label for="g1">Kapasitas global</label><input class="input" type="number" id="g1" min="55" value="60"></div>
        <div class="field mb-0"><label for="gR">Alasan <span class="req">*</span></label><textarea class="input" id="gR" data-required></textarea><div class="error-text"></div></div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
    </form>
  </dialog>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  (function () {
    var data = [['IT', 20, 18, 'Hampir penuh'], ['Keuangan', 12, 5, ''], ['Pemasaran', 13, 4, ''], ['SDM', 10, 3, '']];
    document.getElementById('rows').innerHTML = data.map(function (r) {
      var p = Math.round(r[2] / r[1] * 100);
      return '<tr><td><strong>' + r[0] + '</strong></td><td class="text-right">' + r[1] + '</td><td class="text-right">' + r[2] + '</td><td class="text-right"><strong>' + (r[1] - r[2]) + '</strong></td><td><div style="display:flex;align-items:center;gap:10px"><div class="meter' + (p >= 90 ? ' gold' : '') + '" style="flex:1" title="' + p + '% terpakai"><span style="width:' + p + '%"></span></div><span class="xs muted" style="width:36px">' + p + '%</span></div></td><td>' + (r[3] ? '<span class="badge badge-warning">' + r[3] + '</span>' : '<span class="xs subtle">—</span>') + '</td></tr>';
    }).join('');
    var ids = ['a1', 'a2', 'a3', 'a4'], before = 55;
    function sum() {
      var t = ids.reduce(function (s, id) { return s + (parseInt(document.getElementById(id).value, 10) || 0); }, 0);
      var bad = ids.some(function (id) { var el = document.getElementById(id); return +el.value < +el.min; });
      var box = document.getElementById('sumBox');
      box.className = 'alert ' + (t > 60 || bad ? 'alert-error' : 'alert-info');
      box.innerHTML = NTP.icon(t > 60 || bad ? 'alert' : 'info') + '<p>Total alokasi: <strong>' + before + ' → ' + t + '</strong> dari kapasitas 60' + (t > 60 ? ' — melebihi kapasitas global.' : bad ? ' — ada alokasi di bawah jumlah terpakai.' : ' · belum dialokasikan ' + (60 - t) + '.') + '</p>';
      document.getElementById('adjSave').disabled = t > 60 || bad;
    }
    ids.forEach(function (id) { document.getElementById(id).addEventListener('input', sum); });
    sum();
  })();
</script>
<?php View::end() ?>
