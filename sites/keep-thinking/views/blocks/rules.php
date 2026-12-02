<?php
/**
 * 铁律网格：items[] {title, desc}，大号衬线编号
 *
 * @var array $block
 */
if (empty($block['items'])) return;
?>
<ol class="rules">
  <?php foreach ($block['items'] as $i => $r): ?>
  <li class="rule">
    <span class="rule-num" aria-hidden="true"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
    <div class="rule-body">
      <h3><?= h((string)($r['title'] ?? '')) ?></h3>
      <p><?= proto_inline((string)($r['desc'] ?? '')) ?></p>
    </div>
  </li>
  <?php endforeach; ?>
</ol>
