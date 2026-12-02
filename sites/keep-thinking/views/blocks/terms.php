<?php
/**
 * 术语卡网格：items[] {term, en, who, def}
 *
 * @var array $block
 */
if (empty($block['items'])) return;
?>
<div class="terms">
  <?php foreach ($block['items'] as $it): ?>
  <article class="term">
    <h3><?= h((string)($it['term'] ?? '')) ?><?php if (!empty($it['en'])): ?><small><?= h((string)$it['en']) ?></small><?php endif; ?></h3>
    <?php if (!empty($it['who']) && $it['who'] !== '—'): ?><p class="term-who">提出 · <?= h((string)$it['who']) ?></p><?php endif; ?>
    <p class="term-def"><?= proto_inline((string)($it['def'] ?? '')) ?></p>
  </article>
  <?php endforeach; ?>
</div>
