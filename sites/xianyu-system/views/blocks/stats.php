<?php
/**
 * 数据速览：items[] {num, label, note}；大数字横排，note 用于标注口径
 *
 * @var array $block
 */
if (empty($block['items'])) return;
?>
<dl class="stats">
  <?php foreach ($block['items'] as $it): ?>
  <div class="stat">
    <dt class="stat-num"><?= h((string)($it['num'] ?? '')) ?></dt>
    <dd class="stat-label"><?= h((string)($it['label'] ?? '')) ?></dd>
    <?php if (!empty($it['note'])): ?><dd class="stat-note"><?= h((string)$it['note']) ?></dd><?php endif; ?>
  </div>
  <?php endforeach; ?>
</dl>
