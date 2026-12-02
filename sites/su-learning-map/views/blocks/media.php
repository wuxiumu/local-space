<?php
/**
 * 单条媒体（本站新增块）：kind=image|video；src + title + caption + url 回链
 * 图片支持点击放大（与 gallery 同款 dialog .lightbox），视频用原生 controls。
 *
 * @var array $site
 * @var array $block
 */
if (empty($block['src'])) return;
$res  = proto_res($site, (string)$block['src']);
$kind = (($block['kind'] ?? 'image') === 'video') ? 'video' : 'image';
$mid  = 'media-' . ($block['id'] ?? 'x');
$cap  = (string)($block['cap_title'] ?? $block['title'] ?? ''); // 图注标题优先 cap_title（title 留给区块头）
?>
<figure class="media-block<?= $kind === 'video' ? ' is-video' : '' ?>">
  <?php if ($kind === 'video'): ?>
  <video src="<?= h($res) ?>" controls loop playsinline preload="metadata" aria-label="<?= h($cap) ?>"></video>
  <?php else: ?>
  <button type="button" class="gallery-open" data-lightbox="<?= h($mid) ?>" aria-label="放大查看：<?= h($cap) ?>">
    <img src="<?= h($res) ?>" alt="<?= h((string)($block['caption'] ?? $cap)) ?>" loading="lazy">
  </button>
  <dialog class="lightbox" id="<?= h($mid) ?>" data-lightbox-dialog>
    <img src="<?= h($res) ?>" alt="<?= h((string)($block['caption'] ?? '')) ?>">
    <p><?= h($cap) ?><?php if (!empty($block['caption'])): ?> · <?= h((string)$block['caption']) ?><?php endif; ?></p>
  </dialog>
  <?php endif; ?>
  <?php if ($cap !== '' || !empty($block['caption']) || !empty($block['url'])): ?>
  <figcaption>
    <?php if ($cap !== ''): ?><b><?= h($cap) ?></b><?php endif; ?>
    <?php if (!empty($block['caption'])): ?><span><?= h((string)$block['caption']) ?></span><?php endif; ?>
    <?php if (!empty($block['url'])): ?><a class="media-src" href="<?= h((string)$block['url']) ?>" target="_blank" rel="noopener">回原文 ↗</a><?php endif; ?>
  </figcaption>
  <?php endif; ?>
</figure>
