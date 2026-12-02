<?php
/**
 * 阅读地图：章节列表（编号 / 标题 / 段落数），点击锚点跳章节
 *
 * @var array $block
 */
?>
<ol class="toc">
  <?php foreach (($block['items'] ?? []) as $item): ?>
  <li>
    <a href="<?= h((string)($item['to'] ?? '#fulltext')) ?>">
      <span class="toc-no"><?= h((string)($item['no'] ?? '')) ?></span>
      <span class="toc-title"><?= h((string)($item['title'] ?? '')) ?></span>
      <span class="toc-n"><?= (int)($item['n'] ?? 0) ?> 段</span>
    </a>
  </li>
  <?php endforeach; ?>
</ol>
