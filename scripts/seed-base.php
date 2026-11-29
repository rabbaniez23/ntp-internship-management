<?php
declare(strict_types=1);

/*
 * Data acuan yang dibutuhkan aplikasi (aman untuk produksi, idempoten):
 * daftar persyaratan berkas lamaran. Departemen & kuota diatur HR (atau seed demo).
 *   php scripts/seed-base.php
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Support\Db;

$requirements = [
    ['CV', 'CV', 'Daftar riwayat hidup terbaru.', 1, 10],
    ['SURAT_PENGANTAR', 'Surat pengantar kampus', 'Bertanda tangan dan bercap kampus.', 1, 20],
    ['TRANSKRIP', 'Transkrip nilai', 'Transkrip resmi dari kampus.', 1, 30],
    ['PORTOFOLIO', 'Portofolio', 'Lampiran tambahan (opsional).', 0, 40],
];

$added = 0;
foreach ($requirements as [$code, $label, $desc, $required, $order]) {
    if (Db::value('SELECT id FROM document_requirements WHERE code = ?', [$code]) !== null) {
        continue;
    }
    Db::insert(
        'INSERT INTO document_requirements (code, label, description, is_required, sort_order) VALUES (?, ?, ?, ?, ?)',
        [$code, $label, $desc, $required, $order]
    );
    $added++;
}
echo "Persyaratan berkas: {$added} ditambahkan.\n";
