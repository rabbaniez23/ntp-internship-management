<?php
/**
 * P-01 Dashboard peserta.
 * @var ?array $app @var array $reviews @var array $previous @var array $timeline @var int $docCount @var int $reqCount
 * @var ?array $meeting @var ?array $placement
 */

use App\Services\DatePeriodService;
use App\Support\Auth;
use App\Support\View;

$user = Auth::user();
$first = explode(' ', trim($user['name']))[0];
?>
<div class="page-head">
  <div>
    <ol class="crumbs"><li>Peserta</li><li>Dashboard</li></ol>
    <h1>Dashboard</h1>
    <p><?= e(today_long()) ?></p>
  </div>
</div>

<?php if ($app === null): ?>
  <section data-panel="seleksi" class="stack">
    <div class="welcome">
      <div class="welcome-row">
        <div>
          <span class="eyebrow">Program magang</span>
          <h2 style="font-size:28px;font-weight:900;margin-bottom:6px">Halo, <?= e($first) ?>! Siap memulai lamaran?</h2>
          <p>Isi data diri, pilih departemen dan periode magang, lalu unggah berkas PDF. Draf bisa disimpan kapan saja.</p>
          <div class="btn-row mt-16"><a class="btn btn-accent btn-lg" href="/participant/applications/new"><?= icon('edit') ?>Buat lamaran</a></div>
        </div>
        <div class="glass"><div class="xs" style="opacity:.8">Status saat ini</div><div class="big" style="font-size:20px">Belum ada lamaran</div><div class="xs" style="opacity:.8;margin-top:4px">Langkah 1 dari 5</div></div>
      </div>
    </div>
    <div class="card">
      <h2>Yang perlu kamu siapkan</h2>
      <ul class="ticks mb-0">
        <li><?= icon('checkCircle') ?><span>CV, surat pengantar kampus, dan transkrip nilai dalam format PDF (maks. 10 MB per file).</span></li>
        <li><?= icon('checkCircle') ?><span>Periode magang minimal 3 bulan kalender, misalnya 4 Januari sampai 3 April.</span></li>
        <li><?= icon('checkCircle') ?><span>Satu departemen tujuan. Departemen tidak dapat diganti setelah lamaran dikirim.</span></li>
      </ul>
    </div>
  </section>
<?php else:
    $v = (int) $app['current_submission_version'];
    $status = $app['status'];
    $id = (int) $app['id'];
    $stepNo = match ($status) {
        'draft' => 1, 'submitted', 'under_review', 'revision_requested' => 2,
        'document_approved', 'meeting_scheduled' => 3, 'awaiting_final_decision', 'final_approved' => 4, default => 5,
    };
    [$headline, $lead] = match ($status) {
        'draft'              => ["Halo, {$first}! Lamaranmu masih berupa draf", 'Lengkapi data dan unggah berkas, lalu kirim lamaran agar dapat diperiksa.'],
        'submitted', 'under_review' => ['Lamaranmu sedang ditinjau', "HR dan {$app['department_name']} sedang memeriksa berkas versi {$v}."],
        'revision_requested' => ['Berkasmu perlu diperbaiki', 'Baca catatan revisi, perbaiki berkas, lalu kirim ulang sebagai versi baru.'],
        'document_approved'  => ['Berkasmu sudah disetujui 🎉', "HR dan {$app['department_name']} telah menyetujui berkas versi {$v}. Tahap berikutnya adalah pertemuan dengan HR dan departemen."],
        'meeting_scheduled'  => ['Pertemuan sudah dijadwalkan', $meeting ? 'Pertemuan seleksi pada ' . fmt_dt($meeting['starts_at']) . '. Konfirmasi kehadiranmu.' : 'Cek menu Jadwal pertemuan.'],
        'awaiting_final_decision' => ['Menunggu keputusan akhir', "Pertemuan selesai. HR dan {$app['department_name']} sedang menentukan hasil seleksi."],
        'final_approved'     => ['Selamat, kamu lolos seleksi 🎉', 'HR akan menetapkan periode final dan pembimbing sesuai kuota penerimaan.'],
        'accepted'           => ['Selamat, kamu diterima magang 🎉', $placement ? 'Penempatan ' . status_label($placement['status']) . ' · ' . fmt_date($placement['start_date'], true) . ' – ' . fmt_date($placement['end_date'], true) . '.' : 'Cek menu Magang saya.'],
        'rejected'           => ['Lamaran tidak dapat dilanjutkan', 'Terima kasih sudah mendaftar. Kamu dapat mengajukan lamaran baru bila sesuai.'],
        'withdrawn'          => ['Lamaran dibatalkan', 'Lamaran ini sudah kamu batalkan. Kamu dapat membuat lamaran baru kapan saja.'],
        default              => ['Lamaranmu sedang diproses', status_label($status)],
    };
?>
<section data-panel="seleksi" class="stack">
  <div class="welcome">
    <div class="welcome-row">
      <div>
        <span class="eyebrow">Lamaran <?= e($app['public_number']) ?></span>
        <h2 style="font-size:28px;font-weight:900;margin-bottom:6px"><?= e($headline) ?></h2>
        <p><?= e($lead) ?></p>
        <div class="meta">
          <span><?= icon('building', 'ico-sm') ?><?= e($app['department_name']) ?></span>
          <span><?= icon('calendar', 'ico-sm') ?>Usulan <?= e(fmt_date($app['proposed_start_date'], true)) ?> – <?= e(fmt_date($app['proposed_end_date'], true)) ?></span>
          <span><?= icon('clock', 'ico-sm') ?><?= DatePeriodService::monthsBetween($app['proposed_start_date'], $app['proposed_end_date']) ?> bulan kalender</span>
        </div>
      </div>
      <div class="glass"><div class="xs" style="opacity:.8">Status saat ini</div><div class="big" style="font-size:20px"><?= e(status_label($status)) ?></div><div class="xs" style="opacity:.8;margin-top:4px">Langkah <?= $stepNo ?> dari 5</div></div>
    </div>
  </div>

  <?php
  $na = match ($status) {
      'draft'              => ['edit', 'Lengkapi dan kirim lamaran', 'Berkas terunggah ' . $docCount . ' dari ' . $reqCount . ' berkas wajib.', ["/participant/applications/{$id}/edit", 'Lanjutkan pengisian']],
      'submitted', 'under_review' => ['hourglass', 'Tunggu pemeriksaan berkas', 'Kamu akan menerima notifikasi setiap ada keputusan dari HR atau departemen.', ["/participant/applications/{$id}", 'Lihat detail lamaran']],
      'revision_requested' => ['edit', 'Perbaiki berkas lamaran', 'Unggah berkas yang diperbaiki, lalu kirim ulang. Versi lama tetap tersimpan.', ["/participant/applications/{$id}/edit?step=3", 'Perbaiki berkas']],
      'document_approved'  => ['calendar', 'Tunggu jadwal pertemuan', 'HR akan menjadwalkan pertemuan dengan kamu dan departemen. Jadwal akan muncul di menu Jadwal pertemuan.', ['/participant/meetings', 'Jadwal pertemuan']],
      'meeting_scheduled'  => ['calendar', 'Konfirmasi kehadiran pertemuan', $meeting ? fmt_dt($meeting['starts_at']) . ' · ' . ($meeting['mode'] === 'online' ? 'daring' : (string) $meeting['location']) : 'Lihat detail jadwal.', [$meeting ? '/meetings/' . (int) $meeting['id'] : '/participant/meetings', 'Buka jadwal pertemuan']],
      'awaiting_final_decision' => ['hourglass', 'Tunggu keputusan akhir', 'Kamu akan menerima notifikasi setelah HR dan departemen memutuskan.', ["/participant/applications/{$id}", 'Lihat detail lamaran']],
      'final_approved'     => ['hourglass', 'Tunggu penempatan dari HR', 'Penempatan disahkan sesuai ketersediaan kuota tahun mulai magang.', ["/participant/applications/{$id}", 'Lihat detail lamaran']],
      'accepted'           => $placement && $placement['status'] === 'pending_confirmation'
                                ? ['briefcase', 'Konfirmasi penempatan magang', 'Periksa periode final dan pembimbing, lalu konfirmasi penempatan.', ['/participant/placement', 'Konfirmasi penempatan']]
                                : ['briefcase', 'Lihat penempatan magang', $placement ? 'Mulai ' . fmt_date($placement['start_date']) . ' · pembimbing ' . $placement['supervisor_name'] . '.' : '', ['/participant/placement', 'Magang saya']],
      'rejected', 'withdrawn' => ['file', 'Buat lamaran baru', $status === 'rejected' && $app['public_rejection_reason'] ? 'Alasan: ' . $app['public_rejection_reason'] : 'Riwayat lamaran sebelumnya tetap tersimpan.', ['/participant/applications/new', 'Buat lamaran baru']],
      default              => null,
  };
  if ($na): ?>
    <div class="next-action">
      <div class="na-ico"><?= icon($na[0], 'ico-lg') ?></div>
      <div class="na-body">
        <span class="eyebrow dark" style="margin-bottom:2px">Langkah berikutnya</span>
        <h3><?= e($na[1]) ?></h3>
        <p class="muted"><?= e($na[2]) ?></p>
        <div class="btn-row"><a class="btn btn-primary" href="<?= e($na[3][0]) ?>"><?= e($na[3][1]) ?></a></div>
      </div>
    </div>
  <?php endif ?>

  <div class="grid grid-main">
    <div class="card">
      <div class="card-head"><div><h2>Perjalanan lamaran</h2><div class="sub">Setiap keputusan tercatat beserta waktunya.</div></div><?= badge($status) ?></div>
      <?= View::partial('partials/timeline', ['items' => $timeline]) ?>
    </div>
    <div class="stack">
      <?php if ($v > 0): ?>
        <div class="card"><?= View::partial('partials/approvals', ['app' => $app, 'reviews' => $reviews, 'previous' => $previous]) ?></div>
      <?php endif ?>
      <div class="card">
        <h3>Ringkasan pengajuan</h3>
        <div class="kv"><span>Departemen</span><span><?= e($app['department_name']) ?></span></div>
        <div class="kv"><span>Periode usulan</span><span><?= e(fmt_date($app['proposed_start_date'], true)) ?> – <?= e(fmt_date($app['proposed_end_date'], true)) ?></span></div>
        <div class="kv"><span>Durasi</span><span><?= DatePeriodService::monthsBetween($app['proposed_start_date'], $app['proposed_end_date']) ?> bulan kalender</span></div>
        <div class="kv"><span>Berkas wajib</span><span><?= $docCount >= $reqCount ? $reqCount : $docCount ?>/<?= $reqCount ?> lengkap</span></div>
        <a class="btn btn-ghost btn-block mt-16" href="/participant/applications/<?= $id ?>">Lihat detail lamaran <?= icon('arrowRight', 'ico-sm') ?></a>
      </div>
      <div class="card">
        <h3>Butuh bantuan?</h3>
        <p class="small muted">Hubungi HR bila ada pertanyaan mengenai lamaranmu.</p>
        <div class="small"><?= icon('mail', 'ico-sm') ?> [email HR belum tersedia]</div>
      </div>
    </div>
  </div>
</section>
<?php endif ?>


