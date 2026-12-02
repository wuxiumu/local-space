<?php
/**
 * 六大能力：编号卡片网格，每张卡 = 一个问题 + 一段解释 + 一句原文，点击跳对应章节
 *
 * @var array $block
 */
?>
<div class="caps">
  <?php foreach (($block['items'] ?? []) as $cap): ?>
  <a class="cap" href="#<?= h((string)($cap['to'] ?? 'fulltext')) ?>">
    <span class="cap-no"><?= h((string)($cap['no'] ?? '')) ?></span>
    <h3><?= h((string)($cap['name'] ?? '')) ?><em><?= h((string)($cap['en'] ?? '')) ?></em></h3>
    <p class="cap-q"><?= h((string)($cap['q'] ?? '')) ?></p>
    <p class="cap-d"><?= h((string)($cap['d'] ?? '')) ?></p>
    <blockquote><?= h((string)($cap['quote'] ?? '')) ?></blockquote>
    <span class="cap-go">读原文 ↓</span>
  </a>
  <?php endforeach; ?>
</div>
