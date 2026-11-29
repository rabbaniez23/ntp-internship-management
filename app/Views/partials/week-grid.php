<?php
/** Kotak progres minggu. @var array $weeks @var ?int $activeId */
use App\Services\ReportService;

$activeId ??= null;
?>
<div class="weeks mt-8" style="grid-template-columns:repeat(<?= min(13, max(7, count($weeks))) ?>,1fr)">
  <?php foreach ($weeks as $w): ?>
    <?php $d = ReportService::display($w); $cls = match ($d['status']) { 'approved' => 'ok', 'revision_requested' => 'rev', 'submitted' => 'sub', default => $d['current'] ? 'cur' : '' }; ?>
    <a class="week <?= $cls ?>" href="/reports/<?= (int) $w['id'] ?>" title="Minggu ke-<?= (int) $w['week_index'] ?> · <?= e(status_label($d['status'])) ?>"<?= (int) $w['id'] === $activeId ? ' aria-current="true" style="outline:2px solid var(--color-brand)"' : '' ?>><?= (int) $w['week_index'] ?></a>
  <?php endforeach ?>
</div>
