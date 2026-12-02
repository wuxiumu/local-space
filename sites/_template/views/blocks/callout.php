<?php
/**
 * 要点卡片：body 一段话 + 可选 flow[]（输入 → 做法 → 输出 三栏）
 *
 * @var array $block
 */
if (empty($block['body']) && empty($block['flow'])) return;
?>
<div class="callout">
  <?php if (!empty($block['body'])): ?><p class="callout-body"><?= proto_inline((string)$block['body']) ?></p><?php endif; ?>
  <?php if (!empty($block['flow'])): ?>
  <ol class="flow">
    <?php foreach ($block['flow'] as $step): ?>
    <li>
      <span class="flow-label"><?= h((string)($step['label'] ?? '')) ?></span>
      <span class="flow-text"><?= h((string)($step['text'] ?? '')) ?></span>
    </li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>
</div>
