<?php
/**
 * 灵魂拷问手风琴：items[] {q, a}，点问题展开答案，同一时间只开一个
 *
 * @var array $block
 */
if (empty($block['items'])) return;
?>
<ol class="qa" data-qa>
  <?php foreach ($block['items'] as $i => $it): ?>
  <li class="qa-item">
    <button type="button" class="qa-q" aria-expanded="false">
      <span class="qa-num" aria-hidden="true"><?= $i + 1 ?></span>
      <span class="qa-text"><?= h((string)($it['q'] ?? '')) ?></span>
      <span class="qa-caret" aria-hidden="true">＋</span>
    </button>
    <div class="qa-a">
      <div class="qa-a-inner"><p><?= proto_inline((string)($it['a'] ?? '')) ?></p></div>
    </div>
  </li>
  <?php endforeach; ?>
</ol>
