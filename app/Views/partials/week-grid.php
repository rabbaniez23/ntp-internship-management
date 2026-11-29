<?php
/** Kotak progres minggu (lebar menyesuaikan kartu). @var array $weeks @var ?int $activeId */
use App\Services\ReportService;

$activeId ??= null;
?>
<div class="weeks mt-8" style="grid-template-columns:repeat(auto-fill,minmax(30px,1fr))">
  <?php foreach ($weeks as $w): ?>
    <?php $d = ReportService::display($w); $cls = match ($d['status']) { 'approved' => 'ok', 'revision_requested' => 'rev', 'submitted' => 'sub', default => $d['current'] ? 'cur' : '' }; ?>
    <a class="week <?= $cls ?>" href="/reports/<?= (int) $w['id'] ?>" style="text-decoration:none<?= (int) $w['id'] === $activeId ? ';outline:2px solid var(--color-brand);outline-offset:2px' : '' ?>" title="Minggu ke-<?= (int) $w['week_index'] ?> · <?= e(status_label($d['status'])) ?>" aria-label="Minggu ke-<?= (int) $w['week_index'] ?>, <?= e(status_label($d['status'])) ?>"<?= (int) $w['id'] === $activeId ? ' aria-current="true"' : '' ?>><?= (int) $w['week_index'] ?></a>
  <?php endforeach ?>
</div>
