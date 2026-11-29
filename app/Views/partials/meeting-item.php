<?php
/**
 * Satu baris pertemuan mendatang (list). @var array $m (dengan 'people') @var bool $showParticipant
 */
$p = local_parts($m['starts_at']);
$showParticipant ??= true;
$roleLabel = static fn (array $u) => match ($u['role']) { 'hr' => 'HR', 'department' => 'Dept', default => 'Peserta' };
?>
<li>
  <div class="meeting" style="flex:1;min-width:260px">
    <div class="date-tile"><div class="mo"><?= e($p['mo']) ?></div><div class="dy"><?= e($p['dy']) ?></div><div class="wk"><?= e(mb_substr($p['wk'], 0, 3)) ?></div></div>
    <div class="m-body">
      <a class="strong" href="/meetings/<?= (int) $m['id'] ?>"><?= $showParticipant ? e($m['participant_name']) : 'Pertemuan seleksi' ?></a> <span class="muted">· <?= e($m['department_name']) ?> · <?= e($m['public_number']) ?></span>
      <div class="m-meta">
        <span><?= icon('clock', 'ico-sm') ?><?= e(fmt_time_range($m['starts_at'], $m['ends_at'])) ?></span>
        <span><?= icon($m['mode'] === 'online' ? 'video' : 'pin', 'ico-sm') ?><?= $m['mode'] === 'online' ? 'Daring' : e((string) $m['location']) ?></span>
        <?php if ((int) $m['version'] > 1): ?><span><?= icon('refresh', 'ico-sm') ?>Jadwal versi <?= (int) $m['version'] ?></span><?php endif ?>
      </div>
      <div class="small" style="display:flex;flex-wrap:wrap;gap:8px 16px">
        <?php foreach ($m['people'] as $u): ?>
          <span><?= e($roleLabel($u)) ?> <?= e(explode(' ', (string) $u['name'])[0]) ?> <?= badge($u['response']) ?></span>
        <?php endforeach ?>
      </div>
    </div>
  </div>
  <div class="btn-row"><a class="btn btn-secondary btn-sm" href="/meetings/<?= (int) $m['id'] ?>">Buka</a></div>
</li>
