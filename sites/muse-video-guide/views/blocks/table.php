<?php
/**
 * 表格块：columns[] + rows[][]；单元格支持 **加粗** / `代码` 行内标记；note 可选放表下
 *
 * @var array $block
 */
$columns = array_values($block['columns'] ?? []);
$rows = array_values($block['rows'] ?? []);
if (!$columns || !$rows) return;
?>
<div class="tablewrap">
  <table class="table">
    <thead>
      <tr><?php foreach ($columns as $c): ?><th><?= h((string)$c) ?></th><?php endforeach; ?></tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <?php foreach (array_values($r) as $i => $cell): ?>
        <td<?= $i === 0 ? ' class="cell-head"' : '' ?>><?= proto_inline((string)$cell) ?></td>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php if (!empty($block['note'])): ?><p class="table-note"><?= proto_inline((string)$block['note']) ?></p><?php endif; ?>
