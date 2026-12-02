<?php
/**
 * 踩坑清单：items[] {title, status, rows[{label,text}]}
 * status → 彩色状态标签：已解决 / 接受现状 / 解决办法 / 部分验证
 * foot 可选，渲染成底部「还欠一项」提示
 *
 * @var array $block
 */
$items = array_values($block['items'] ?? []);
if (!$items) return;
$kindMap = ['已解决' => 'ok', '接受现状' => 'hold', '解决办法' => 'fix', '部分验证' => 'fix'];
?>
<ol class="pits">
  <?php foreach ($items as $i => $it): $cls = $kindMap[(string)($it['status'] ?? '')] ?? 'fix'; ?>
  <li class="pit">
    <div class="pit-head">
      <span class="pit-no"><?= $i + 1 ?></span>
      <h3 class="pit-title"><?= h((string)($it['title'] ?? '')) ?></h3>
      <span class="pit-status is-<?= $cls ?>"><?= h((string)($it['status'] ?? '解决办法')) ?></span>
    </div>
    <dl class="pit-rows">
      <?php foreach (($it['rows'] ?? []) as $row): ?>
      <div class="pit-row">
        <dt><?= h((string)($row['label'] ?? '')) ?></dt>
        <dd><?= proto_inline((string)($row['text'] ?? '')) ?></dd>
      </div>
      <?php endforeach; ?>
    </dl>
  </li>
  <?php endforeach; ?>
</ol>
<?php if (!empty($block['foot'])): ?>
<p class="tip"><b>还欠一项</b><?= proto_inline((string)$block['foot']) ?></p>
<?php endif; ?>
