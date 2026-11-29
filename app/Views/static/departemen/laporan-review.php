<?php
// Halaman Review laporan: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head">
    <div>
      <ol class="crumbs"><li><a href="/department/dashboard">Dashboard</a></li><li><a href="/department/reports">Laporan bimbingan</a></li><li>Rina Maharani · Minggu ke-10</li></ol>
      <h1>Laporan Minggu ke-10</h1>
      <p>Rina Maharani · 3–9 November 2026 · dikirim 9 Nov 2026, 21.40 WIB (tepat waktu)</p>
    </div>
    <span data-status="submitted"></span>
  </div>
  <div class="grid grid-main">
    <div class="stack">
      <div class="card">
        <div class="card-head"><h2>File kiriman</h2><span class="badge badge-outline no-dot">Versi 1</span></div>
        <div class="file-row"><span class="f-ico">PDF</span><div class="f-body"><div class="f-name">Laporan_M10_Rina.pdf</div><div class="f-meta">1,4 MB · 9 Nov 2026</div></div><a class="btn btn-ghost btn-sm" href="#"><i data-ico="eye" data-cls="ico-sm"></i>Buka</a><a class="btn btn-ghost btn-sm" href="#" aria-label="Unduh"><i data-ico="download" data-cls="ico-sm"></i></a></div>
        <div class="photo light mt-16" style="aspect-ratio:16/9;border-radius:var(--radius-lg)"><div class="ph"><i data-ico="file"></i>Laporan_M10_Rina.pdf — klik <strong>Buka</strong> untuk membaca laporan</div></div>
        <h3 class="mt-24">Ringkasan dari peserta</h3>
        <p class="muted">Menyelesaikan integrasi endpoint absensi, menulis 12 unit test, dan memperbaiki bug validasi tanggal.</p>
      </div>
      <div class="card">
        <h2>Diskusi</h2>
        <div class="thread mt-16">
          <div class="comment"><span class="avatar sm c3" aria-hidden="true">RM</span><div class="bubble"><div class="c-meta"><strong>Rina Maharani</strong> · 9 Nov 2026, 21.40 WIB</div>Laporan minggu ke-10 terlampir, Pak.</div></div>
        </div>
      </div>
    </div>
    <aside class="stack">
      <form class="card" id="revForm" novalidate>
        <h3>Keputusan review</h3>
        <div class="segmented mt-8" data-toggle id="dec" style="width:100%">
          <button type="button" data-value="approve" aria-pressed="true" style="flex:1;justify-content:center"><i data-ico="check" data-cls="ico-sm"></i>Setujui</button>
          <button type="button" data-value="revise" aria-pressed="false" style="flex:1;justify-content:center"><i data-ico="edit" data-cls="ico-sm"></i>Minta revisi</button>
        </div>
        <div class="field mt-16"><label for="cm">Komentar untuk peserta <span id="cmReq" class="muted small">(opsional)</span></label><textarea class="input" id="cm" placeholder="Tuliskan masukan…"></textarea><div class="error-text" id="cmErr"></div></div>
        <button class="btn btn-primary btn-block" type="submit" id="revBtn">Setujui laporan</button>
      </form>
      <div class="card">
        <h3>Progres Rina</h3>
        <div class="weeks mt-8" style="grid-template-columns:repeat(7,1fr)">
          <span class="week ok">1</span><span class="week ok">2</span><span class="week ok">3</span><span class="week ok">4</span><span class="week ok">5</span><span class="week ok">6</span><span class="week ok">7</span><span class="week ok">8</span><span class="week rev">9</span><span class="week sub">10</span><span class="week cur">11</span><span class="week">12</span><span class="week">13</span>
        </div>
        <div class="kv mt-16"><span>Disetujui</span><span>8 / 13</span></div>
        <div class="kv"><span>Periode</span><span>1 Sep – 30 Nov 2026</span></div>
      </div>
    </aside>
  </div>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  (function () {
    var mode = 'approve', $ = function (id) { return document.getElementById(id); };
    document.addEventListener('ntp:ready', function () {
      $('dec').addEventListener('change', function (e) {
        mode = e.detail;
        $('revBtn').textContent = mode === 'approve' ? 'Setujui laporan' : 'Kirim permintaan revisi';
        $('cmReq').innerHTML = mode === 'approve' ? '(opsional)' : '<span class="req">* wajib</span>';
      });
    });
    $('revForm').addEventListener('submit', function (e) {
      e.preventDefault();
      if (mode === 'revise' && !$('cm').value.trim()) { $('cm').setAttribute('aria-invalid', 'true'); $('cmErr').textContent = 'Komentar wajib diisi saat meminta revisi.'; $('cm').focus(); return; }
      $('cm').removeAttribute('aria-invalid'); $('cmErr').textContent = '';
      NTP.toast(mode === 'approve' ? 'Laporan Minggu ke-10 disetujui.' : 'Permintaan revisi terkirim ke Rina.');
    });
  })();
</script>
<?php View::end() ?>
