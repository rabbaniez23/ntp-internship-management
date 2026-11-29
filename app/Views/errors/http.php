<?php
/** @var int $status @var string $code @var string $message @var ?Throwable $debug */

use App\Support\Auth;
use App\Support\Log;

$user = Auth::user();
$home = $user ? Auth::homeUrl($user) : '/';
$heading = match (true) {
    $code === 'CSRF_INVALID' => 'Sesi formulir kedaluwarsa',
    default => match ($status) {
    403     => 'Akses ditolak',
    404     => 'Halaman tidak ditemukan',
    405     => 'Permintaan tidak didukung',
    409     => 'Data sudah berubah',
    413     => 'File terlalu besar',
    429     => 'Terlalu banyak percobaan',
    500     => 'Terjadi kesalahan',
    default => 'Tidak dapat diproses',
    },
};
?>
<div class="card" style="max-width:640px;margin:48px auto">
  <div class="empty">
    <div class="e-ico"><?= icon($status === 404 ? 'search' : 'alert', 'ico-lg') ?></div>
    <p class="eyebrow dark"><?= (int) $status ?></p>
    <h1 style="font-size:24px"><?= e($heading) ?></h1>
    <p><?= e($message) ?></p>
    <div class="btn-row" style="justify-content:center">
      <a class="btn btn-primary" href="<?= e($home) ?>"><?= $user ? 'Kembali ke dashboard' : 'Ke beranda' ?></a>
    </div>
    <p class="xs subtle mt-16">Kode referensi: <?= e(Log::requestId()) ?></p>
    <?php if ($debug): ?>
      <pre style="text-align:left;white-space:pre-wrap;font-size:12px;background:#fff5f5;padding:12px;border-radius:8px;margin-top:16px"><?= e(get_class($debug) . ': ' . $debug->getMessage() . "\n" . $debug->getFile() . ':' . $debug->getLine()) ?></pre>
    <?php endif ?>
  </div>
</div>
