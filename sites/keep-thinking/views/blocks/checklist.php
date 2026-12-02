<?php
/**
 * 保命习惯清单：items[] 可勾选，进度条 + 进度存在浏览器 localStorage（key 带站点与块 id）
 * suffix 可改进度文案，如「3 / 6 项在练」
 *
 * @var array $site
 * @var array $block
 */
if (empty($block['items'])) return;
$key = 'proto:' . $site['id'] . ':' . ($block['id'] ?? 'checklist');
$suffix = (string)($block['suffix'] ?? ' 已完成');
?>
<div class="checklist" data-checklist data-checklist-key="<?= h($key) ?>" data-checklist-suffix="<?= h($suffix) ?>">
  <div class="checklist-progress">
    <div class="checklist-track"><div class="checklist-bar" data-checklist-bar></div></div>
    <span class="checklist-text" data-checklist-text>0 / <?= count($block['items']) ?><?= h($suffix) ?></span>
  </div>
  <ul>
    <?php foreach ($block['items'] as $i => $item): ?>
    <li><label><input type="checkbox" value="<?= $i ?>"><span><?= proto_inline((string)$item) ?></span></label></li>
    <?php endforeach; ?>
  </ul>
  <button type="button" class="linklike" data-checklist-reset>清空重勾</button>
</div>
