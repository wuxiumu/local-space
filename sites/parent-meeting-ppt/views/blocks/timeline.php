<?php
/**
 * 时间线：items[] {when, title, desc?, hot?}
 * hot = 起爆窗口，用强调色标记
 *
 * @var array $block
 */
if (empty($block['items'])) return;
?>
<ol class="timeline">
  <?php foreach ($block['items'] as $it): ?>
  <li class="tl-item<?= !empty($it['hot']) ? ' is-hot' : '' ?>">
    <span class="tl-dot" aria-hidden="true"></span>
    <div class="tl-main">
      <p class="tl-when"><?= h((string)($it['when'] ?? '')) ?></p>
      <h3 class="tl-title"><?= h((string)($it['title'] ?? '')) ?></h3>
      <?php if (!empty($it['desc'])): ?><p class="tl-desc"><?= proto_inline((string)$it['desc']) ?></p><?php endif; ?>
    </div>
  </li>
  <?php endforeach; ?>
</ol>
