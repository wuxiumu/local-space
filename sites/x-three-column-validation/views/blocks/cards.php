<?php
/**
 * 卡片网格：cards[] {title, desc, quote?, tags?}；quote 是引用的原文，放在卡片最上面
 *
 * @var array $block
 */
if (empty($block['cards'])) return;
?>
<div class="cards">
  <?php foreach ($block['cards'] as $card): ?>
  <article class="card">
    <?php if (!empty($card['quote'])): ?><blockquote><?= h((string)$card['quote']) ?></blockquote><?php endif; ?>
    <h3><?= h((string)($card['title'] ?? '')) ?></h3>
    <?php if (!empty($card['desc'])): ?><p><?= proto_inline((string)$card['desc']) ?></p><?php endif; ?>
    <?php if (!empty($card['tags'])): ?>
    <ul class="tags"><?php foreach ($card['tags'] as $tag): ?><li><?= h((string)$tag) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>
</div>
