<?php
/**
 * Panel persetujuan berkas untuk versi aktif.
 * @var array $app
 * @var array $reviews       ReviewRepository::forVersion(...) diindeks role
 * @var array $previous      review versi sebelumnya (opsional)
 */
$labels = ['hr' => ['HR', 'c1', 'HR'], 'department' => [$app['department_name'], 'c2', $app['department_code']]];
?>
<div class="card-head"><h3>Persetujuan berkas</h3><span class="badge badge-outline no-dot">Versi <?= (int) $app['current_submission_version'] ?></span></div>
<?php foreach ($labels as $role => [$name, $tone, $abbr]): $rv = $reviews[$role] ?? null; ?>
  <div class="approval">
    <div class="who"><span class="avatar sm <?= $tone ?>" aria-hidden="true"><?= e(mb_substr((string) $abbr, 0, 3)) ?></span>
      <div><strong><?= e($name) ?></strong>
        <span class="meta"><?php if ($rv && $rv['decision'] !== 'pending'): ?><?= e(($rv['actor_name'] ? $rv['actor_name'] . ' · ' : '') . fmt_dt($rv['decided_at'], true)) ?><?php else: ?>Belum memutuskan<?php endif ?></span>
      </div>
    </div>
    <?= badge($rv['decision'] ?? 'pending') ?>
  </div>
  <?php if ($rv && $rv['public_reason'] && $rv['decision'] !== 'approved'): ?>
    <div class="approval-note">“<?= e($rv['public_reason']) ?>”</div>
  <?php endif ?>
<?php endforeach ?>
<?php if (!empty($previous)): ?>
  <div class="approval-note prev-version">Versi sebelumnya (v<?= (int) $app['current_submission_version'] - 1 ?>):
    <?php $parts = [];
    foreach ($labels as $role => [$name]) {
        $parts[] = $name . ' — ' . mb_strtolower(status_label($previous[$role]['decision'] ?? 'pending'));
    }
    echo e(implode(' · ', $parts)); ?>.
  </div>
<?php endif ?>
