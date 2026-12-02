<?php
/**
 * 对比滑块：items[] {label, before, after, caption}
 * 底图是成图（after），原照（before）从左侧按 --p 的宽度露出；默认露 12%，提示可以拖
 *
 * @var array $site
 * @var array $block
 */
$items = array_values(array_filter(($block['items'] ?? []), fn($it) => !empty($it['before']) && !empty($it['after'])));
if (!$items) return;
?>
<div class="compare" data-compare>
  <div class="compare-stage">
    <?php foreach ($items as $i => $it): ?>
    <figure class="compare-item<?= $i === 0 ? ' is-current' : '' ?>" data-compare-item="<?= $i ?>" data-caption="<?= h((string)($it['caption'] ?? '')) ?>">
      <div class="compare-frame">
        <img class="compare-after" src="<?= h(proto_res($site, (string)$it['after'])) ?>" alt="成图：衣服平铺在木地板上，带本人的影子和脚">
        <img class="compare-before" src="<?= h(proto_res($site, (string)$it['before'])) ?>" alt="原照：穿搭照" loading="lazy">
        <span class="compare-handle" aria-hidden="true"><i>⇔</i></span>
        <span class="compare-tag compare-tag-before">原照</span>
        <span class="compare-tag compare-tag-after">成图</span>
      </div>
      <input class="compare-range" type="range" min="0" max="100" value="12" step="1" aria-label="拖动对比原照和成图">
      <figcaption class="compare-caption"><?= h((string)($it['caption'] ?? '')) ?></figcaption>
    </figure>
    <?php endforeach; ?>
  </div>
  <?php if (count($items) > 1): ?>
  <div class="compare-thumbs">
    <?php foreach ($items as $i => $it): ?>
    <button type="button" class="compare-thumb<?= $i === 0 ? ' is-current' : '' ?>" data-compare-thumb="<?= $i ?>">
      <img src="<?= h(proto_res($site, (string)$it['after'])) ?>" alt="" loading="lazy">
      <span><?= h((string)($it['label'] ?? '第 ' . ($i + 1) . ' 组')) ?></span>
    </button>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
