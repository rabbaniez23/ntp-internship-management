<?php
// Halaman Laporan mingguan: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head">
    <div>
      <ol class="crumbs"><li><a href="/participant/dashboard">Dashboard</a></li><li><a href="/participant/reports">Laporan mingguan</a></li><li>Minggu ke-9</li></ol>
      <h1>Laporan Minggu ke-9</h1>
      <p>27 Oktober – 2 November 2026 · tenggat 3 November 2026, 23.59 WIB</p>
    </div>
    <span data-status="revision_requested"></span>
  </div>

  <div class="grid grid-main">
    <div class="stack">
      <div class="alert alert-warning"><i data-ico="edit"></i><p><strong>Pembimbing meminta revisi.</strong> Unggah versi baru — versi sebelumnya tetap tersimpan di riwayat.</p></div>
      <form class="card" data-demo="Laporan versi 2 terkirim ke pembimbing.">
        <h2>Kirim perbaikan (versi 2)</h2>
        <p class="muted small">Cukup unggah PDF laporanmu. Ringkasan bersifat opsional.</p>
        <div class="field mt-16"><div class="label">File laporan <span class="req">*</span></div>
          <label class="dropzone"><span class="dz-ico"><i data-ico="upload" data-cls="ico-lg"></i></span><span class="dz-body"><span class="dz-title">Pilih atau seret file laporan</span><span class="dz-meta" style="display:block">PDF · maks. 10 MB</span></span><span class="btn btn-ghost btn-sm">Pilih file</span><input type="file" accept="application/pdf" aria-label="Unggah file laporan"></label>
        </div>
        <div class="field"><label for="sum">Ringkasan perubahan <span class="muted small">(opsional)</span></label><textarea class="input" id="sum" placeholder="Contoh: menambahkan tangkapan layar hasil pengujian API pada bagian 3."></textarea></div>
        <div class="btn-row">
          <button class="btn btn-primary" type="submit"><i data-ico="send"></i>Kirim ke pembimbing</button>
          <button class="btn btn-secondary" type="button" data-toast="Draf tersimpan.">Simpan draf</button>
        </div>
      </form>

      <div class="card">
        <h2>Diskusi dengan pembimbing</h2>
        <div class="thread mt-16">
          <div class="comment me"><span class="avatar sm c3" aria-hidden="true">RM</span><div class="bubble"><div class="c-meta"><strong>Kamu</strong> · 3 Nov 2026, 20.14 WIB · v1 dikirim</div>Laporan minggu ke-9 berisi integrasi endpoint absensi dan pengujian awal.</div></div>
          <div class="comment"><span class="avatar sm c2" aria-hidden="true">BP</span><div class="bubble"><div class="c-meta"><strong>Bayu Pratama</strong> · 6 Nov 2026, 09.30 WIB · meminta revisi</div>Tambahkan tangkapan layar hasil pengujian API dan jelaskan kendala yang ditemui beserta solusinya.</div></div>
        </div>
        <form class="mt-16" data-demo="Komentar terkirim.">
          <label class="sr-only" for="cmt">Tulis komentar</label>
          <div style="display:flex;gap:10px"><input class="input" id="cmt" placeholder="Tulis komentar untuk pembimbing…"><button class="btn btn-primary" type="submit" aria-label="Kirim komentar"><i data-ico="send"></i></button></div>
        </form>
      </div>
    </div>

    <aside class="stack">
      <div class="card">
        <h3>Riwayat versi</h3>
        <div class="file-row mt-8"><span class="f-ico">PDF</span><div class="f-body"><div class="f-name">Laporan_M9_v1.pdf</div><div class="f-meta">1,2 MB · 3 Nov 2026</div></div><a class="btn btn-ghost btn-sm" href="#" aria-label="Lihat versi 1"><i data-ico="eye" data-cls="ico-sm"></i></a></div>
        <p class="xs subtle mt-8">Kiriman lama tidak pernah ditimpa.</p>
      </div>
      <div class="card">
        <h3>Info minggu ini</h3>
        <div class="kv"><span>Minggu</span><span>9 dari 13</span></div>
        <div class="kv"><span>Pembimbing</span><span>Bayu Pratama</span></div>
        <div class="kv"><span>Dikirim</span><span>Tepat waktu</span></div>
        <div class="kv"><span>Versi</span><span>1 → 2</span></div>
      </div>
    </aside>
  </div>
