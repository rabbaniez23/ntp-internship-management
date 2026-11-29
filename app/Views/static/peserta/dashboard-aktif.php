<?php
// Contoh tampilan dashboard saat magang aktif (fase 5). Dibuka lewat /participant/dashboard#aktif.
use App\Support\View;
?>
<section data-panel="aktif" class="stack" hidden>
    <div class="welcome">
      <div class="welcome-row">
        <div>
          <span class="eyebrow">Tugas minggu ini</span>
          <h2 style="font-size:28px;font-weight:900;margin-bottom:6px">Laporan Minggu ke-11</h2>
          <p>Periode 10–16 November 2026 · tenggat <strong style="color:#fff">17 November 2026, 23.59 WIB</strong></p>
          <div class="btn-row mt-16"><a class="btn btn-accent btn-lg" href="/participant/reports/weekly"><i data-ico="upload"></i>Unggah laporan mingguan</a><a class="btn btn-outline-light" href="/participant/reports">Semua laporan</a></div>
        </div>
        <div class="glass"><div class="xs" style="opacity:.8">Sisa waktu</div><div class="big">7 hari</div><div class="xs" style="opacity:.8;margin-top:4px">Minggu 11 dari 13</div></div>
      </div>
    </div>

    <div class="grid grid-4">
      <div class="card stat"><div class="stat-top"><div><div class="label">Laporan disetujui</div><div class="value">8<small> / 13</small></div></div><span class="stat-ico green"><i data-ico="checkCircle"></i></span></div><div class="meter green"><span style="width:62%"></span></div></div>
      <div class="card stat"><div class="stat-top"><div><div class="label">Perlu revisi</div><div class="value">1</div></div><span class="stat-ico gold"><i data-ico="edit"></i></span></div><div class="ctx">Minggu ke-9</div></div>
      <div class="card stat"><div class="stat-top"><div><div class="label">Menunggu review</div><div class="value">1</div></div><span class="stat-ico"><i data-ico="hourglass"></i></span></div><div class="ctx">Minggu ke-10</div></div>
      <div class="card stat"><div class="stat-top"><div><div class="label">Hari magang tersisa</div><div class="value">20</div></div><span class="stat-ico"><i data-ico="calendar"></i></span></div><div class="ctx">Selesai 30 Nov 2026</div></div>
    </div>

    <div class="grid grid-main">
      <div class="card">
        <div class="card-head"><div><h2>Progres laporan mingguan</h2><div class="sub">Klik minggu untuk membuka laporan.</div></div><a class="more" href="/participant/reports">Lihat daftar <i data-ico="chevronRight" data-cls="ico-sm"></i></a></div>
        <div class="weeks" id="weeks"></div>
        <div class="legend mt-16"><span><i style="background:var(--color-success);border-color:var(--color-success)"></i>Disetujui</span><span><i style="background:var(--color-info-soft)"></i>Menunggu review</span><span><i style="background:var(--color-warning-soft);border-color:#E7B54A"></i>Perlu revisi</span><span><i style="background:#fff;border-color:var(--color-accent)"></i>Minggu ini</span><span><i style="background:var(--color-neutral-soft)"></i>Belum dibuka</span></div>
        <hr>
        <h3>Catatan terbaru pembimbing</h3>
        <div class="thread">
          <div class="comment"><span class="avatar sm c2" aria-hidden="true">BP</span><div class="bubble"><div class="c-meta"><strong>Bayu Pratama</strong> · Minggu ke-9 · 6 Nov 2026</div>Tambahkan tangkapan layar hasil pengujian API dan jelaskan kendala yang ditemui.</div></div>
        </div>
        <a class="btn btn-secondary mt-16" href="/participant/reports/weekly"><i data-ico="edit"></i>Perbaiki laporan Minggu ke-9</a>
      </div>
      <div class="stack">
        <div class="card">
          <h3>Info magang</h3>
          <div class="kv"><span>Departemen</span><span>IT</span></div>
          <div class="kv"><span>Pembimbing</span><span>Bayu Pratama</span></div>
          <div class="kv"><span>Periode</span><span>1 Sep – 30 Nov 2026</span></div>
          <div class="kv"><span>Status</span><span data-status="active"></span></div>
          <a class="btn btn-ghost btn-block mt-16" href="/participant/placement#aktif">Detail magang</a>
        </div>
        <div class="card">
          <h3>Laporan akhir</h3>
          <p class="small muted">Dibuka mulai 17 November 2026. Tenggat 7 Desember 2026.</p>
          <a class="btn btn-ghost btn-block" href="/participant/final-report">Lihat ketentuan</a>
        </div>
      </div>
    </div>
  </section>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  (function () {
    var st = ['ok', 'ok', 'ok', 'ok', 'ok', 'ok', 'ok', 'ok', 'rev', 'sub', 'cur', '', ''];
    var lbl = { ok: 'disetujui', rev: 'perlu revisi', sub: 'menunggu review', cur: 'minggu ini', '': 'belum dibuka' };
    document.getElementById('weeks').innerHTML = st.map(function (s, i) {
      return '<a class="week ' + s + '" href="' + (s ? '/participant/reports/weekly' : '#') + '" title="Minggu ke-' + (i + 1) + ': ' + lbl[s] + '" aria-label="Minggu ke-' + (i + 1) + ', ' + lbl[s] + '" style="text-decoration:none">' + (i + 1) + '</a>';
    }).join('');
    function show() { var on = location.hash === '#aktif'; document.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== (on ? 'aktif' : 'seleksi'); }); }
    show(); window.addEventListener('hashchange', show);
  })();
</script>
<?php View::end() ?>
