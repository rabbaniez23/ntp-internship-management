<?php
/** Beranda publik. @var array $quotaByName @var array $quotaDepartments @var ?int $quotaYear @var int $quotaCapacity @var int $departmentCount */
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Program Magang — NTP Internship</title>
  <meta name="description" content="Daftar program magang, unggah berkas, ikuti pertemuan, dan kumpulkan laporan dalam satu akun.">
  <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body>
  <a class="skip-link" href="#konten">Lewati ke konten</a>

  <header class="pub-header">
    <div class="wrap">
      <a class="brand" href="/"><span class="logo-chip"><img src="/assets/img/logo-ntp.webp" alt="PT Nusantara Turbin dan Propulsi" width="230" height="34"></span><span class="brand-sub">Internship<br>Program</span></a>
      <nav class="pub-nav" aria-label="Navigasi publik">
        <a class="lnk" href="#program">Program</a>
        <a class="lnk" href="#tentang">Tentang NTP</a>
        <a class="lnk" href="#departemen">Departemen</a>
        <a class="lnk" href="#alur">Alur</a>
        <a class="lnk" href="#ketersediaan">Ketersediaan</a>
        <a class="lnk" href="#faq">FAQ</a>
        <a class="btn btn-outline-light hide-md" href="/login" style="margin-left:8px">Masuk</a>
        <a class="btn btn-accent" href="/register">Daftar</a>
        <button class="icon-btn mobile-toggle" aria-expanded="false" aria-controls="mobileMenu" aria-label="Buka menu"><i data-ico="menu"></i></button>
      </nav>
    </div>
  </header>
  <nav class="mobile-menu" id="mobileMenu" aria-label="Menu seluler">
    <a href="#program">Program</a><a href="#tentang">Tentang NTP</a><a href="#departemen">Departemen</a><a href="#alur">Alur pendaftaran</a><a href="#ketersediaan">Ketersediaan</a><a href="#faq">FAQ</a><a href="/login">Masuk</a>
  </nav>

  <main id="konten">
    <!-- HERO -->
    <section class="hero">
      <video class="hero-bg" id="heroVideo" autoplay muted loop playsinline preload="auto" poster="/assets/img/video-poster.jpg" aria-hidden="true"><source src="/assets/video/ntp-hero.mp4" type="video/mp4"></video>
      <div class="hero-shade" aria-hidden="true"></div>
      <button type="button" class="video-toggle hero-toggle" id="vidBtn" aria-label="Jeda video latar"><i data-ico="pause"></i></button>
      <div class="wrap">
        <div>
          <span class="pill"><?php if ($quotaYear): ?><b>Dibuka</b> Pendaftaran magang periode <?= e((string) $quotaYear) ?><?php else: ?><b>Segera</b> Pendaftaran magang akan dibuka<?php endif ?></span>
          <h1><span class="light">Bangun karier dari</span> <em>pengalaman nyata</em> <span class="light">bersama tim profesional</span></h1>
          <p class="lead">Daftar, unggah berkas, ikuti pertemuan, hingga kumpulkan laporan magang — semuanya dalam satu akun yang rapi dan transparan.</p>
          <div class="btn-row">
            <a class="btn btn-accent btn-lg" href="/register">Daftar sekarang <i data-ico="arrowRight"></i></a>
            <a class="btn btn-outline-light btn-lg" href="#alur">Lihat alur pendaftaran</a>
          </div>
          <div class="trust">
            <span><i data-ico="checkCircle"></i>Minimal 3 bulan kalender</span>
            <span><i data-ico="checkCircle"></i>Status lamaran real-time</span>
            <span><i data-ico="checkCircle"></i>Dibimbing pembimbing departemen</span>
          </div>
        </div>
        <div class="hero-visual">
          <div class="photo hero-photo">
            <img src="/assets/img/hero-foto.jpg" alt="Kunjungan rombongan TNI AU meninjau komponen mesin di fasilitas PT Nusantara Turbin dan Propulsi" width="1200" height="800">
          </div>
        </div>
      </div>
    </section>

    <!-- STATS -->
    <div class="wrap stats-strip">
      <div class="inner">
        <div class="s"><span class="stat-ico"><i data-ico="users"></i></span><div><div class="num"><?= (int) $quotaCapacity ?></div><div class="cap">Kuota penerimaan tahun <?= e($quotaYear ?? '') ?></div></div></div>
        <div class="s"><span class="stat-ico gold"><i data-ico="building"></i></span><div><div class="num"><?= (int) $departmentCount ?></div><div class="cap">Departemen tujuan</div></div></div>
        <div class="s"><span class="stat-ico green"><i data-ico="clock"></i></span><div><div class="num">3 bln</div><div class="cap">Durasi minimal magang</div></div></div>
        <div class="s"><span class="stat-ico"><i data-ico="shield"></i></span><div><div class="num">1</div><div class="cap">Akun untuk seluruh proses</div></div></div>
      </div>
    </div>

    <!-- PROGRAM -->
    <section class="pub-section" id="program">
      <div class="wrap">
        <div class="sec-head center reveal">
          <span class="eyebrow">Program dan syarat</span>
          <h2><span class="light">Semua yang perlu</span> kamu siapkan</h2>
          <p>Prosesnya jelas sejak awal: syarat berkas, durasi, dan tahapan seleksi dapat kamu pantau langsung dari dashboard.</p>
        </div>
        <div class="grid grid-4">
          <div class="card feature card-hover reveal"><div class="f-ico"><i data-ico="clock" data-cls="ico-lg"></i></div><h3>Durasi minimal</h3><p>Magang berlangsung minimal <strong>3 bulan kalender</strong> sesuai periode yang disepakati.</p></div>
          <div class="card feature card-hover reveal"><div class="f-ico"><i data-ico="file" data-cls="ico-lg"></i></div><h3>Berkas PDF</h3><p>CV, surat pengantar kampus, dan transkrip nilai. Maksimal 10 MB per file.</p></div>
          <div class="card feature card-hover reveal"><div class="f-ico"><i data-ico="target" data-cls="ico-lg"></i></div><h3>Pilih departemen</h3><p>Ajukan departemen dan tanggal mulai yang sesuai dengan minat dan jadwal kampusmu.</p></div>
          <div class="card feature card-hover reveal"><div class="f-ico"><i data-ico="shield" data-cls="ico-lg"></i></div><h3>Data aman</h3><p>Berkasmu disimpan privat dan hanya dapat dibuka oleh HR serta departemen terkait.</p></div>
        </div>
      </div>
    </section>

    <!-- DEPARTEMEN -->
    <section class="pub-section alt" id="departemen">
      <div class="wrap">
        <div class="sec-head reveal">
          <span class="eyebrow">Departemen</span>
          <h2><span class="light">Temukan tempat yang tepat untuk</span> berkembang</h2>
          <p>Setiap departemen memiliki kuota tahunan dan pembimbing yang akan mendampingimu selama magang.</p>
        </div>
        <div class="grid grid-4">
          <article class="card dept-card card-hover reveal">
            <div class="photo light"><span class="dept-tag badge badge-brand no-dot">Teknologi</span><div class="ph"><i data-ico="code"></i><code>assets/img/dept-it.jpg</code></div><img src="/assets/img/dept-it.jpg" alt="Departemen IT"></div>
            <div class="d-body"><h3>Departemen IT</h3><p>Pengembangan aplikasi, infrastruktur, dan analisis data.</p><div class="d-foot"><span class="muted">Kuota <?= e($quotaYear ?? '') ?></span><strong><?= (int) ($quotaByName['Departemen IT'] ?? 0) ?> orang</strong></div></div>
          </article>
          <article class="card dept-card card-hover reveal">
            <div class="photo light"><span class="dept-tag badge badge-brand no-dot">Finansial</span><div class="ph"><i data-ico="coins"></i><code>assets/img/dept-keuangan.jpg</code></div><img src="/assets/img/dept-keuangan.jpg" alt="Departemen Keuangan"></div>
            <div class="d-body"><h3>Keuangan</h3><p>Akuntansi, anggaran, pelaporan, dan administrasi keuangan.</p><div class="d-foot"><span class="muted">Kuota <?= e($quotaYear ?? '') ?></span><strong><?= (int) ($quotaByName['Keuangan'] ?? 0) ?> orang</strong></div></div>
          </article>
          <article class="card dept-card card-hover reveal">
            <div class="photo light"><span class="dept-tag badge badge-brand no-dot">Kreatif</span><div class="ph"><i data-ico="megaphone"></i><code>assets/img/dept-pemasaran.jpg</code></div><img src="/assets/img/dept-pemasaran.jpg" alt="Departemen Pemasaran"></div>
            <div class="d-body"><h3>Pemasaran</h3><p>Riset pasar, konten digital, dan komunikasi brand.</p><div class="d-foot"><span class="muted">Kuota <?= e($quotaYear ?? '') ?></span><strong><?= (int) ($quotaByName['Pemasaran'] ?? 0) ?> orang</strong></div></div>
          </article>
          <article class="card dept-card card-hover reveal">
            <div class="photo light"><span class="dept-tag badge badge-brand no-dot">People</span><div class="ph"><i data-ico="heart"></i><code>assets/img/dept-sdm.jpg</code></div><img src="/assets/img/dept-sdm.jpg" alt="Departemen SDM"></div>
            <div class="d-body"><h3>SDM</h3><p>Rekrutmen, pengembangan karyawan, dan administrasi HR.</p><div class="d-foot"><span class="muted">Kuota <?= e($quotaYear ?? '') ?></span><strong><?= (int) ($quotaByName['SDM'] ?? 0) ?> orang</strong></div></div>
          </article>
        </div>
      </div>
    </section>

    <!-- TENTANG NTP -->
    <section class="pub-section" id="tentang">
      <div class="wrap">
        <div class="sec-head reveal">
          <span class="eyebrow">Tentang NTP</span>
          <h2><span class="light">Belajar langsung di lingkungan</span> industri turbin dan propulsi</h2>
          <p>PT Nusantara Turbin dan Propulsi bergerak di bidang perawatan dan perbaikan mesin pesawat serta turbin industri. Peserta magang belajar dari tim profesional di lingkungan kerja yang nyata.</p>
        </div>
        <div class="gallery">
          <figure class="g-item reveal"><div class="photo"><img src="/assets/img/ntp-aero.webp" alt="Teknisi NTP memeriksa mesin pesawat" loading="lazy"></div><figcaption><strong>Aero engine</strong><span>Perawatan &amp; perbaikan mesin pesawat</span></figcaption></figure>
          <figure class="g-item reveal"><div class="photo"><img src="/assets/img/ntp-industrial.webp" alt="Teknisi NTP menangani turbin industri" loading="lazy"></div><figcaption><strong>Industrial</strong><span>Turbin &amp; kompresor industri</span></figcaption></figure>
          <figure class="g-item reveal"><div class="photo"><img src="/assets/img/ntp-coating.webp" alt="Proses coating komponen mesin" loading="lazy"></div><figcaption><strong>Coating</strong><span>Pelapisan &amp; perlakuan permukaan</span></figcaption></figure>
          <figure class="g-item reveal"><div class="photo"><img src="/assets/img/ntp-pump.webp" alt="Pengelasan dan perbaikan komponen" loading="lazy"></div><figcaption><strong>Repair</strong><span>Perbaikan pompa &amp; komponen</span></figcaption></figure>
        </div>
      </div>
    </section>

    <!-- ALUR -->
    <section class="pub-section tint" id="alur">
      <div class="wrap">
        <div class="sec-head center reveal">
          <span class="eyebrow">Alur pendaftaran</span>
          <h2><span class="light">Lima langkah menuju</span> hari pertama magang</h2>
          <p>Kamu selalu tahu posisi lamaranmu dan apa langkah berikutnya.</p>
        </div>
        <ol class="flow">
          <li class="reveal"><div class="fl-ico"><i data-ico="user" data-cls="ico-lg"></i><b>1</b></div><h3>Buat akun</h3><p>Daftar dengan email dan lengkapi profilmu.</p></li>
          <li class="reveal"><div class="fl-ico"><i data-ico="upload" data-cls="ico-lg"></i><b>2</b></div><h3>Kirim berkas</h3><p>Pilih departemen, periode, dan unggah berkas PDF.</p></li>
          <li class="reveal"><div class="fl-ico"><i data-ico="checkCircle" data-cls="ico-lg"></i><b>3</b></div><h3>Pemeriksaan</h3><p>HR dan departemen meninjau berkasmu bersama.</p></li>
          <li class="reveal"><div class="fl-ico"><i data-ico="video" data-cls="ico-lg"></i><b>4</b></div><h3>Pertemuan</h3><p>Ikuti pertemuan daring atau luring sesuai jadwal.</p></li>
          <li class="reveal"><div class="fl-ico"><i data-ico="briefcase" data-cls="ico-lg"></i><b>5</b></div><h3>Mulai magang</h3><p>Konfirmasi penempatan dan mulai kirim laporan.</p></li>
        </ol>
      </div>
    </section>

    <!-- SPLIT -->
    <section class="pub-section alt">
      <div class="wrap split">
        <div class="photo light reveal">
          <img src="/assets/img/ntp-gedung.webp" alt="Kawasan kantor dan fasilitas PT Nusantara Turbin dan Propulsi dari udara">
          <span class="photo-credit">Kawasan NTP</span>
        </div>
        <div class="reveal">
          <span class="eyebrow">Satu akun, satu perjalanan</span>
          <h2 style="font-size:36px;font-weight:900;line-height:1.2"><span class="light">Dari pendaftaran sampai laporan akhir,</span> semuanya tercatat rapi</h2>
          <p class="muted" style="font-size:17px">Akun yang sama dipakai untuk seleksi dan selama magang berlangsung. Tidak perlu mengirim ulang data yang sudah ada.</p>
          <ul class="ticks">
            <li><i data-ico="checkCircle"></i><span><strong>Timeline lamaran</strong> — lihat setiap keputusan HR dan departemen beserta alasannya.</span></li>
            <li><i data-ico="checkCircle"></i><span><strong>Jadwal pertemuan</strong> — konfirmasi kehadiran atau minta jadwal lain dengan satu klik.</span></li>
            <li><i data-ico="checkCircle"></i><span><strong>Laporan mingguan</strong> — unggah PDF, terima komentar pembimbing, dan perbaiki bila perlu.</span></li>
          </ul>
          <a class="btn btn-primary btn-lg" href="/register">Mulai daftar <i data-ico="arrowRight"></i></a>
        </div>
      </div>
    </section>

    <!-- KETERSEDIAAN -->
    <section class="pub-section" id="ketersediaan">
      <div class="wrap">
        <div class="sec-head reveal">
          <span class="eyebrow">Ketersediaan ringkas</span>
          <h2><span class="light">Sisa kuota penerimaan</span> tahun <?= e($quotaYear ?? '') ?></h2>
          <p>Angka agregat per departemen. Kuota terpakai saat penempatan disahkan HR, bukan saat mendaftar.</p>
        </div>
        <?php if ($quotaDepartments): ?>
        <div class="avail">
          <?php foreach ($quotaDepartments as $q): $pct = $q['capacity'] > 0 ? (int) round($q['used_count'] / $q['capacity'] * 100) : 0; ?>
          <div class="a reveal"><div class="muted small strong"><?= e($q['name']) ?></div><div class="num"><?= (int) $q['remaining'] ?> <small class="muted" style="font-size:15px">tersisa</small></div><div class="meter mt-8"><span style="width:<?= $pct ?>%"></span></div><div class="xs muted mt-8"><?= (int) $q['used_count'] ?> dari <?= (int) $q['capacity'] ?> terpakai</div></div>
          <?php endforeach ?>
        </div>
        <?php else: ?>
        <p class="muted">Kuota penerimaan untuk tahun ini belum diumumkan.</p>
        <?php endif ?>
      </div>
    </section>

    <!-- FAQ -->
    <section class="pub-section alt" id="faq">
      <div class="wrap" style="max-width:860px">
        <div class="sec-head center reveal">
          <span class="eyebrow">FAQ</span>
          <h2><span class="light">Pertanyaan yang</span> sering diajukan</h2>
        </div>
        <div class="accordion reveal">
          <details open><summary>Berapa lama durasi magang? <i data-ico="chevronDown"></i></summary><div class="acc-body">Minimal tiga bulan kalender, misalnya 5 Januari sampai 4 April. Durasi dihitung per bulan kalender, bukan 90 hari tetap.</div></details>
          <details><summary>Apakah lamaran saya bisa ditolak satu pihak saja? <i data-ico="chevronDown"></i></summary><div class="acc-body">Ya. Lamaran harus disetujui HR dan departemen tujuan. Jika salah satu menolak sebelum diterima, lamaran dihentikan dan alasannya ditampilkan di dashboard.</div></details>
          <details><summary>Kapan kuota saya dihitung? <i data-ico="chevronDown"></i></summary><div class="acc-body">Kuota dipakai saat HR mengesahkan penempatanmu — bukan saat mendaftar, mengunggah berkas, atau mengikuti pertemuan.</div></details>
          <details><summary>Bagaimana jika berkas saya perlu revisi? <i data-ico="chevronDown"></i></summary><div class="acc-body">Kamu akan menerima notifikasi beserta catatan revisi. Unggah berkas yang diperbaiki; riwayat versi sebelumnya tetap tersimpan.</div></details>
          <details><summary>Saya lupa password, apa yang harus dilakukan? <i data-ico="chevronDown"></i></summary><div class="acc-body">Hubungi HR untuk verifikasi. HR akan membuatkan tautan reset sekali pakai untuk akunmu.</div></details>
        </div>
      </div>
    </section>

    <!-- CTA -->
    <section class="pub-section" style="padding-top:0;background:#fff">
      <div class="wrap">
        <div class="cta-band reveal">
          <div><h2><span class="light">Siap memulai</span> perjalanan magangmu?</h2><p>Buat akun dalam dua menit dan lengkapi berkasmu kapan saja — draf tersimpan otomatis.</p></div>
          <div class="btn-row"><a class="btn btn-primary btn-lg" href="/register">Buat akun gratis <i data-ico="arrowRight"></i></a><a class="btn btn-secondary btn-lg" href="/login">Masuk</a></div>
        </div>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="wrap">
      <div class="cols">
        <div>
          <a class="brand" href="/" style="padding:0;margin-bottom:16px"><span class="logo-chip"><img src="/assets/img/logo-ntp.webp" alt="PT Nusantara Turbin dan Propulsi" width="230" height="34"></span><span class="brand-sub">Internship<br>Program</span></a>
          <p>Sistem rekrutmen dan pengelolaan magang — dari pendaftaran hingga penyelesaian.</p>
        </div>
        <div><h4>Program</h4><ul><li><a href="#program">Syarat</a></li><li><a href="#tentang">Tentang NTP</a></li><li><a href="#departemen">Departemen</a></li><li><a href="#alur">Alur</a></li><li><a href="#faq">FAQ</a></li></ul></div>
        <div><h4>Akun</h4><ul><li><a href="/register">Daftar</a></li><li><a href="/login">Masuk</a></li><li><a href="/password-help">Lupa password</a></li></ul></div>
        <div><h4>Kontak HR</h4><ul><li><i data-ico="mail" data-cls="ico-sm"></i> [email resmi belum tersedia]</li><li><i data-ico="phone" data-cls="ico-sm"></i> [telepon belum tersedia]</li><li><i data-ico="pin" data-cls="ico-sm"></i> [alamat kantor]</li></ul></div>
      </div>
      <div class="bottom"><span>© 2026 PT Nusantara Turbin dan Propulsi</span><span>Internship Management</span></div>
    </div>
  </footer>
  <script src="<?= asset('assets/js/app.js') ?>"></script>
  <script nonce="<?= nonce() ?>">
    (function () {
      var v = document.getElementById('heroVideo'), b = document.getElementById('vidBtn');
      function set(playing) { b.setAttribute('aria-label', playing ? 'Jeda video latar' : 'Putar video latar'); b.innerHTML = NTP.icon(playing ? 'pause' : 'play'); }
      // Hormati prefers-reduced-motion: video tidak diputar otomatis.
      if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) { v.removeAttribute('autoplay'); v.pause(); set(false); }
      b.addEventListener('click', function () { if (v.paused) { v.play(); set(true); } else { v.pause(); set(false); } });
    })();
  </script>
</body>
</html>
