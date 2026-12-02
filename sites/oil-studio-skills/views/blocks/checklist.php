<?php
/**
 * 验收清单：items[] 可勾选，进度条 + 进度存在浏览器 localStorage（key 带站点与块 id）
 *
 * @var array $site
 * @var array $block
 */
if (empty($block['items'])) return;
$key = 'proto:' . $site['id'] . ':' . ($block['id'] ?? 'checklist');
?>
<div class="checklist" data-checklist data-checklist-key="<?= h($key) ?>">
  <div class="checklist-progress">
    <div class="checklist-track"><div class="checklist-bar" data-checklist-bar></div></div>
    <span class="checklist-text" data-checklist-text>0 / <?= count($block['items']) ?></span>
  </div>
  <ul>
    <?php foreach ($block['items'] as $i => $item): ?>
    <li><label><input type="checkbox" value="<?= $i ?>"><span><?= proto_inline((string)$item) ?></span></label></li>
    <?php endforeach; ?>
  </ul>
  <button type="button" class="linklike" data-checklist-reset>清空重勾</button>
</div>
