<?php
// Halaman Magang saya: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head">
    <div>
      <ol class="crumbs"><li><a href="/participant/dashboard">Dashboard</a></li><li>Magang saya</li></ol>
      <h1>Magang saya</h1>
      <p>Konfirmasi penempatan, periode, dan riwayat magang.</p>
    </div>
  </div>

  <!-- P-05 Konfirmasi placement -->
  <section data-panel="konfirmasi" class="stack">
    <div class="next-action">
      <div class="na-ico"><i data-ico="briefcase" data-cls="ico-lg"></i></div>
      <div class="na-body">
        <span class="eyebrow dark" style="margin-bottom:2px">Perlu tindakanmu</span>
        <h3>Selamat! HR telah mengesahkan penempatanmu</h3>
        <p class="muted mb-0">Periksa periode final dan pembimbing di bawah, lalu konfirmasi paling lambat <strong>24 November 2026</strong>.</p>
      </div>
      <span data-status="pending_confirmation"></span>
    </div>

    <div class="grid grid-main">
      <div class="card">
        <h2>Detail penempatan</h2>
        <div class="grid grid-2 mt-16">
          <div class="card" style="box-shadow:none;background:var(--color-background)">
            <span class="eyebrow dark">Usulanmu</span>
            <div class="kv"><span>Mulai</span><span>4 Januari 2027</span></div>
            <div class="kv"><span>Selesai</span><span>3 April 2027</span></div>
            <div class="kv"><span>Durasi</span><span>3 bulan</span></div>
          </div>
          <div class="card" style="box-shadow:none;border-color:var(--color-brand);background:var(--color-brand-50)">
            <span class="eyebrow">Periode final dari HR</span>
            <div class="kv"><span>Mulai</span><span>11 Januari 2027</span></div>
            <div class="kv"><span>Selesai</span><span>10 April 2027</span></div>
            <div class="kv"><span>Durasi</span><span>3 bulan</span></div>
          </div>
        </div>
        <div class="alert alert-warning mt-16"><i data-ico="info"></i><p>Periode final <strong>berbeda</strong> dari usulanmu (mundur 1 minggu). Catatan HR: “Menyesuaikan jadwal orientasi peserta baru.”</p></div>
        <dl class="dl">
          <dt>Departemen</dt><dd>IT</dd>
          <dt>Pembimbing</dt><dd>Bayu Pratama</dd>
          <dt>Lokasi</dt><dd>Kantor pusat · lantai 5 (placeholder)</dd>
          <dt>Tahun kuota</dt><dd>2027</dd>
        </dl>
        <hr>
        <div class="btn-row">
          <button class="btn btn-primary" data-toast="Penempatan dikonfirmasi. Sampai jumpa 11 Januari 2027!"><i data-ico="check"></i>Konfirmasi penempatan</button>
          <button class="btn btn-ghost" data-modal="changeDlg"><i data-ico="edit"></i>Minta perubahan periode</button>
        </div>
      </div>
      <aside class="card">
        <h3>Yang terjadi selanjutnya</h3>
        <ol class="timeline mt-16">
          <li class="now"><span class="pt"><i data-ico="check"></i></span><div class="t">Kamu konfirmasi penempatan</div><div class="d">Paling lambat 24 Nov 2026</div></li>
          <li><span class="pt"></span><div class="t">HR mengonfirmasi hari pertama</div><div class="d">11 Januari 2027</div></li>
          <li><span class="pt"></span><div class="t">Laporan mingguan dibuka</div><div class="d">Setiap Senin, tenggat Senin berikutnya</div></li>
          <li><span class="pt"></span><div class="t">Laporan akhir &amp; penyelesaian</div><div class="d">Akhir periode</div></li>
        </ol>
      </aside>
    </div>
  </section>

  <!-- P-10 Magang aktif / riwayat -->
  <section data-panel="aktif" class="stack" hidden>
    <div class="grid grid-4">
      <div class="card stat"><div class="stat-top"><div><div class="label">Status</div><div class="value" style="font-size:22px">Aktif</div></div><span class="stat-ico green"><i data-ico="briefcase"></i></span></div><div class="ctx">sejak 1 Sep 2026</div></div>
      <div class="card stat"><div class="stat-top"><div><div class="label">Progres periode</div><div class="value">78%</div></div><span class="stat-ico"><i data-ico="trend"></i></span></div><div class="meter"><span style="width:78%"></span></div></div>
      <div class="card stat"><div class="stat-top"><div><div class="label">Laporan disetujui</div><div class="value">8<small> / 13</small></div></div><span class="stat-ico gold"><i data-ico="clipboard"></i></span></div><div class="ctx">+ laporan akhir</div></div>
      <div class="card stat"><div class="stat-top"><div><div class="label">Selesai pada</div><div class="value" style="font-size:22px">30 Nov 2026</div></div><span class="stat-ico"><i data-ico="flag"></i></span></div><div class="ctx">20 hari lagi</div></div>
    </div>
    <div class="grid grid-main">
      <div class="card">
        <h2>Detail magang</h2>
        <dl class="dl mt-16">
          <dt>Departemen</dt><dd>IT</dd>
          <dt>Pembimbing</dt><dd>Bayu Pratama</dd>
          <dt>Periode</dt><dd>1 September – 30 November 2026</dd>
          <dt>Hari pertama dikonfirmasi</dt><dd>1 September 2026 oleh HR</dd>
        </dl>
        <hr>
        <h3>Syarat penyelesaian</h3>
        <ul class="checklist">
          <li><i data-ico="checkCircle" data-cls="ok"></i>Periode magang berakhir <span class="muted small">(30 Nov 2026)</span></li>
          <li><i data-ico="clock" data-cls="wait"></i>Seluruh 13 laporan mingguan disetujui <span class="muted small">(8/13)</span></li>
          <li><i data-ico="clock" data-cls="wait"></i>Laporan akhir disetujui</li>
          <li><i data-ico="clock" data-cls="wait"></i>Konfirmasi penyelesaian oleh HR</li>
        </ul>
      </div>
      <aside class="card">
        <h3>Butuh koreksi data?</h3>
        <p class="small muted">Setelah magang selesai, riwayat bersifat baca-saja. Permintaan koreksi diajukan melalui HR.</p>
        <button class="btn btn-ghost btn-block" data-toast="Permintaan koreksi terkirim ke HR.">Ajukan koreksi ke HR</button>
      </aside>
    </div>
  </section>

  <dialog class="modal" id="changeDlg" aria-labelledby="chTitle">
    <form method="dialog" data-confirm="Permintaan perubahan periode terkirim ke HR.">
      <div class="modal-head"><span class="m-ico"><i data-ico="calendar"></i></span><div><h2 id="chTitle">Minta perubahan periode</h2><p>Perubahan membutuhkan persetujuan HR dan departemen. Durasi tetap minimal 3 bulan kalender.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-ico="x"></i></button></div>
      <div class="modal-body">
        <div class="form-grid">
          <div class="field"><label for="chStart">Tanggal mulai baru</label><input class="input" type="date" id="chStart" value="2027-01-04"></div>
          <div class="field"><label for="chEnd">Tanggal selesai baru</label><input class="input" type="date" id="chEnd" value="2027-04-03"></div>
        </div>
        <div class="field mb-0"><label for="chReason">Alasan <span class="req">*</span></label><textarea class="input" id="chReason" data-required></textarea><div class="error-text"></div></div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Kirim permintaan</button></div>
    </form>
  </dialog>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  // Tampilan mengikuti status penempatan. Tampilan magang aktif: magang.html#aktif
  (function () {
    function show() {
      var v = location.hash === '#aktif' ? 'aktif' : 'konfirmasi';
      document.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== v; });
    }
    show();
    window.addEventListener('hashchange', show);
  })();
</script>
<?php View::end() ?>
