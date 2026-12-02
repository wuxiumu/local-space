<?php
/**
 * 段落文本：paragraphs[] / bullets[]；quote=true 时带左侧引用线（用于原文）
 *
 * @var array $block
 */
if (empty($block['paragraphs']) && empty($block['bullets'])) return;
?>
<div class="richtext<?= !empty($block['quote']) ? ' is-quote' : '' ?>">
  <?php foreach (($block['paragraphs'] ?? []) as $p): ?><p><?= proto_inline((string)$p) ?></p><?php endforeach; ?>
  <?php if (!empty($block['bullets'])): ?>
  <ul><?php foreach ($block['bullets'] as $li): ?><li><?= proto_inline((string)$li) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>
</div>
