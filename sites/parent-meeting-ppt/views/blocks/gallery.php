<?php
/**
 * 图片网格：items[] {src, title, caption}；点图看大图（原生 dialog）
 *
 * @var array $site
 * @var array $block
 */
$items = array_values(array_filter(($block['items'] ?? []), fn($it) => !empty($it['src'])));
if (!$items) return;
$gid = 'gal-' . ($block['id'] ?? 'x');
?>
<div class="gallery gallery-<?= count($items) >= 3 ? 'three' : 'two' ?>">
  <?php foreach ($items as $i => $it): ?>
  <figure class="gallery-item">
    <button type="button" class="gallery-open" data-lightbox="<?= h($gid . '-' . $i) ?>" aria-label="放大查看：<?= h((string)($it['title'] ?? '')) ?>">
      <img src="<?= h(proto_res($site, (string)$it['src'])) ?>" alt="<?= h((string)($it['caption'] ?? $it['title'] ?? '')) ?>" loading="lazy">
    </button>
    <dialog class="lightbox" id="<?= h($gid . '-' . $i) ?>" data-lightbox-dialog>
      <img src="<?= h(proto_res($site, (string)$it['src'])) ?>" alt="<?= h((string)($it['caption'] ?? '')) ?>">
      <p><?= h((string)($it['title'] ?? '')) ?><?php if (!empty($it['caption'])): ?> · <?= h((string)$it['caption']) ?><?php endif; ?></p>
    </dialog>
    <?php if (!empty($it['title']) || !empty($it['caption'])): ?>
    <figcaption>
      <?php if (!empty($it['title'])): ?><b><?= h((string)$it['title']) ?></b><?php endif; ?>
      <?php if (!empty($it['caption'])): ?><span><?= h((string)$it['caption']) ?></span><?php endif; ?>
    </figcaption>
    <?php endif; ?>
  </figure>
  <?php endforeach; ?>
</div>
