<?php
// Halaman Pengaturan: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head"><div><ol class="crumbs"><li><a href="/hr/dashboard">Dashboard</a></li><li>Pengaturan</li></ol><h1>Pengaturan</h1><p>Menu sensitif hanya untuk HR pengelola. Perubahan tidak mengubah snapshot lamaran lama.</p></div></div>

  <div class="grid grid-side">
    <aside class="card card-flush">
      <ul class="side-nav" role="tablist" aria-label="Kategori pengaturan" aria-orientation="vertical" style="padding:12px">
        <li><a href="#" role="tab" id="s1" aria-controls="sp1" aria-selected="true"><i data-ico="users"></i>Akun internal</a></li>
        <li><a href="#" role="tab" id="s2" aria-controls="sp2"><i data-ico="building"></i>Departemen</a></li>
        <li><a href="#" role="tab" id="s3" aria-controls="sp3"><i data-ico="clipboard"></i>Checklist berkas</a></li>
        <li><a href="#" role="tab" id="s4" aria-controls="sp4"><i data-ico="clock"></i>Tenggat laporan</a></li>
        <li><a href="#" role="tab" id="s5" aria-controls="sp5"><i data-ico="lock"></i>Reset password</a></li>
      </ul>
    </aside>

    <div>
      <section class="card" role="tabpanel" id="sp1" aria-labelledby="s1">
        <div class="card-head"><div><h2>Akun internal</h2><div class="sub">Akun HR dan departemen. Peserta mendaftar sendiri.</div></div><button class="btn btn-primary" data-toast="Form tambah akun."><i data-ico="plus"></i>Tambah akun</button></div>
        <div class="table-wrap"><table>
          <thead><tr><th>Nama</th><th>Role</th><th>Departemen</th><th>Kapabilitas</th><th>Aktif</th></tr></thead>
          <tbody>
            <tr><td><span class="person"><span class="avatar sm c1" aria-hidden="true">AH</span><span><span class="name">Admin HR</span><span class="sub">hr@demo.test</span></span></span></td><td>HR</td><td>—</td><td><span class="badge badge-brand no-dot">Pengelola</span></td><td><label class="switch"><input type="checkbox" checked aria-label="Aktifkan Admin HR"><span></span></label></td></tr>
            <tr><td><span class="person"><span class="avatar sm c2" aria-hidden="true">BP</span><span><span class="name">Bayu Pratama</span><span class="sub">dept@demo.test</span></span></span></td><td>Departemen</td><td>IT</td><td><span class="badge badge-outline no-dot">Pembimbing</span></td><td><label class="switch"><input type="checkbox" checked aria-label="Aktifkan Bayu Pratama"><span></span></label></td></tr>
            <tr><td><span class="person"><span class="avatar sm c6" aria-hidden="true">RH</span><span><span class="name">Rahmat Hidayat</span><span class="sub">rahmat@demo.test</span></span></span></td><td>Departemen</td><td>IT</td><td><span class="badge badge-outline no-dot">Pembimbing</span></td><td><label class="switch"><input type="checkbox" checked aria-label="Aktifkan Rahmat Hidayat"><span></span></label></td></tr>
            <tr><td><span class="person"><span class="avatar sm c4" aria-hidden="true">NR</span><span><span class="name">Nadia Rahma</span><span class="sub">nadia@demo.test</span></span></span></td><td>Departemen</td><td>Pemasaran</td><td><span class="badge badge-outline no-dot">Reviewer · Pembimbing</span></td><td><label class="switch"><input type="checkbox" checked aria-label="Aktifkan Nadia Rahma"><span></span></label></td></tr>
            <tr><td><span class="person"><span class="avatar sm c5" aria-hidden="true">TW</span><span><span class="name">Tono Wibowo</span><span class="sub">tono@demo.test</span></span></span></td><td>HR</td><td>—</td><td><span class="badge badge-outline no-dot">Staf</span></td><td><label class="switch"><input type="checkbox" aria-label="Aktifkan Tono Wibowo"><span></span></label></td></tr>
          </tbody>
        </table></div>
      </section>

      <section class="card" role="tabpanel" id="sp2" aria-labelledby="s2" hidden>
        <div class="card-head"><h2>Departemen</h2><button class="btn btn-primary" data-toast="Form tambah departemen."><i data-ico="plus"></i>Tambah departemen</button></div>
        <ul class="list">
          <li><span class="person"><span class="stat-ico"><i data-ico="code"></i></span><span><span class="name">IT</span><span class="sub">2 pembimbing · kuota 2027: 20</span></span></span><button class="btn btn-ghost btn-sm">Ubah</button></li>
          <li><span class="person"><span class="stat-ico"><i data-ico="coins"></i></span><span><span class="name">Keuangan</span><span class="sub">1 pembimbing · kuota 2027: 12</span></span></span><button class="btn btn-ghost btn-sm">Ubah</button></li>
          <li><span class="person"><span class="stat-ico"><i data-ico="megaphone"></i></span><span><span class="name">Pemasaran</span><span class="sub">1 pembimbing · kuota 2027: 13</span></span></span><button class="btn btn-ghost btn-sm">Ubah</button></li>
          <li><span class="person"><span class="stat-ico"><i data-ico="heart"></i></span><span><span class="name">SDM</span><span class="sub">1 pembimbing · kuota 2027: 10</span></span></span><button class="btn btn-ghost btn-sm">Ubah</button></li>
        </ul>
      </section>

      <form class="card" role="tabpanel" id="sp3" aria-labelledby="s3" hidden data-demo="Checklist berkas tersimpan. Berlaku untuk lamaran baru.">
        <h2>Checklist berkas</h2>
        <p class="muted small">Berlaku untuk lamaran baru; lamaran yang sudah dikirim tetap memakai checklist lama.</p>
        <ul class="list mt-16">
          <li><span><strong>CV</strong><span class="sub">PDF · wajib</span></span><label class="switch"><input type="checkbox" checked aria-label="CV wajib"><span></span></label></li>
          <li><span><strong>Surat pengantar kampus</strong><span class="sub">PDF · wajib</span></span><label class="switch"><input type="checkbox" checked aria-label="Surat pengantar wajib"><span></span></label></li>
          <li><span><strong>Transkrip nilai</strong><span class="sub">PDF · wajib</span></span><label class="switch"><input type="checkbox" checked aria-label="Transkrip wajib"><span></span></label></li>
          <li><span><strong>Portofolio</strong><span class="sub">PDF · opsional</span></span><label class="switch"><input type="checkbox" aria-label="Portofolio wajib"><span></span></label></li>
        </ul>
        <div class="field mt-16" style="max-width:240px"><label for="mx">Ukuran maksimal per file (MB)</label><input class="input" type="number" id="mx" value="10"></div>
        <button class="btn btn-primary" type="submit">Simpan checklist</button>
      </form>

      <form class="card" role="tabpanel" id="sp4" aria-labelledby="s4" hidden data-demo="Pengaturan tenggat tersimpan.">
        <h2>Tenggat laporan</h2>
        <div class="form-grid mt-16">
          <div class="field"><label for="d1">Laporan mingguan dibuka</label><select class="input" id="d1"><option>Senin, awal minggu</option></select></div>
          <div class="field"><label for="d2">Tenggat mingguan</label><select class="input" id="d2"><option>Hari setelah minggu berakhir, 23.59 WIB</option></select></div>
          <div class="field"><label for="d3">Laporan akhir dibuka</label><select class="input" id="d3"><option>2 minggu sebelum periode berakhir</option></select></div>
          <div class="field"><label for="d4">Tenggat laporan akhir</label><select class="input" id="d4"><option>7 hari setelah periode berakhir</option></select></div>
        </div>
        <button class="btn btn-primary" type="submit">Simpan</button>
      </form>

      <section class="card" role="tabpanel" id="sp5" aria-labelledby="s5" hidden>
        <h2>Reset password</h2>
        <p class="muted small">Buat tautan sekali pakai setelah memverifikasi identitas pengguna secara manual. Tautan hanya ditampilkan sekali.</p>
        <form class="toolbar mt-16" data-demo="Tautan reset sekali pakai dibuat. Berlaku 60 menit.">
          <div class="field grow"><label for="re">Email akun</label><input class="input" type="email" id="re" placeholder="nama@email.com"></div>
          <button class="btn btn-primary" type="submit"><i data-ico="lock"></i>Buat tautan reset</button>
        </form>
      </section>
    </div>
  </div>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  document.querySelectorAll('.side-nav [role=tab]').forEach(function (t) {
    t.addEventListener('click', function (e) { e.preventDefault(); });
    new MutationObserver(function () { t.setAttribute('aria-current', t.getAttribute('aria-selected')); }).observe(t, { attributes: true, attributeFilter: ['aria-selected'] });
  });
</script>
<?php View::end() ?>
