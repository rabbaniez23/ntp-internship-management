<?php
// Halaman Peserta departemen: tampilan dengan data contoh, menunggu fase backend berikutnya.
use App\Support\View;
?>
<div class="page-head">
    <div><ol class="crumbs"><li><a href="/department/dashboard">Dashboard</a></li><li>Peserta departemen</li></ol><h1>Peserta Departemen IT</h1><p>Penempatan di departemenmu. Perubahan kuota dan periode dilakukan oleh HR.</p></div>
    <form class="actions" data-noop>
      <div class="field"><label for="pb">Pembimbing</label><select class="input" id="pb"><option>Semua</option><option>Bayu Pratama</option><option>Rahmat Hidayat</option></select></div>
      <div class="field"><label for="st">Status</label><select class="input" id="st"><option>Semua</option><option>Aktif</option><option>Terjadwal</option><option>Selesai</option></select></div>
    </form>
  </div>
  <div class="grid grid-3" id="cards"></div>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  (function () {
    var d = [
      ['Rina Maharani', 'Bayu Pratama', '1 Sep – 30 Nov 2026', 'active', 78, '8/13'],
      ['Hadi Saputra', 'Bayu Pratama', '15 Sep – 14 Des 2026', 'active', 62, '6/13'],
      ['Joko Susilo', 'Rahmat Hidayat', '13 Okt 2026 – 12 Jan 2027', 'active', 31, '3/13'],
      ['Eko Wijaya', 'Bayu Pratama', '4 Jan – 3 Apr 2027', 'pending_confirmation', 0, '—'],
      ['Dewi Lestari', 'Bayu Pratama', 'Usulan 4 Jan – 3 Apr 2027', 'final_approved', 0, '—'],
      ['Reza Fahlevi', 'Rahmat Hidayat', '1 Jun – 31 Agu 2026', 'completed', 100, '13/13']
    ];
    document.getElementById('cards').innerHTML = d.map(function (r) {
      return '<div class="card card-hover"><div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start"><span class="person">' + NTP.avatar(r[0]) + '<span><span class="name">' + r[0] + '</span><span class="sub">Pembimbing: ' + r[1] + '</span></span></span>' + NTP.badge(r[3]) + '</div>' +
        '<div class="kv mt-16"><span>Periode</span><span>' + r[2] + '</span></div><div class="kv"><span>Laporan disetujui</span><span>' + r[5] + '</span></div>' +
        '<div class="meter mt-8" title="Progres periode ' + r[4] + '%"><span style="width:' + r[4] + '%"></span></div><div class="xs muted mt-8">Progres periode ' + r[4] + '%</div></div>';
    }).join('');
  })();
</script>
<?php View::end() ?>
