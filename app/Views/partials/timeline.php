<?php /** @var array $items dari TimelineService::forApplication */ ?>
<ol class="timeline">
  <?php foreach ($items as $it):
      $cls = ['done' => 'done', 'warn' => 'warn', 'fail' => 'fail', 'now' => 'now', 'todo' => ''][$it['state']] ?? ''; ?>
    <li<?= $cls !== '' ? ' class="' . $cls . '"' : '' ?>>
      <span class="pt"><?= $it['icon'] !== '' ? icon($it['icon']) : '' ?></span>
      <div class="t"><?= e($it['title']) ?></div>
      <?php if ($it['date']): ?><div class="d"><?= e(fmt_dt($it['date'])) ?></div><?php endif ?>
      <?php if (!empty($it['note'])): ?><div class="quote">“<?= e($it['note']) ?>”</div><?php endif ?>
    </li>
  <?php endforeach ?>
</ol>
