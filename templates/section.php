<div class="wrap"><nav class="crumbs" aria-label="Хлебные крошки">
  <a href="/">Главная</a><?= ic('i-chev') ?><span><?= e($page['crumb'] ?? $page['title']) ?></span>
</nav></div>
<section class="sec page"><div class="wrap">
  <?php if (!empty($page['seg'])): ?><?= tarifftabs((string)$page['seg']) ?><?php endif; ?>
  <div class="eyebrow"><?= e($CFG['name']) ?></div>
  <h1><?= e($page['title']) ?></h1>
  <?php if (!empty($page['lead'])): ?><p class="lead"><?= e($page['lead']) ?></p><?php endif; ?>
  <div class="blocks<?php if (!empty($page['news'])): ?> newsbox<?php endif; ?>">
    <?php foreach (($page['blocks'] ?? []) as $b): ?><?= block($b) ?><?php endforeach; ?>
  </div>
</div></section>