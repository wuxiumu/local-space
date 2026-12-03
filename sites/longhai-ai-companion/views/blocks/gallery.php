<?php
/**
 * 图片与视频媒体块：items[] {src, alt, title, caption, video, ratio}
 * - 仅 src：点击原生 <dialog> 放大查看原图
 * - 带 video：内嵌可播放 HTML5 <video controls playsinline>，src 作为 poster 封面
 *
 * @var array $site
 * @var array $block
 */
$items = array_values(array_filter(($block['items'] ?? []), fn($it) => !empty($it['src']) || !empty($it['video'])));
if (!$items) return;
$gid = 'gal-' . ($block['id'] ?? 'x');
$cnt = count($items);
$cols = $cnt === 1 ? 'one' : ($cnt === 2 ? 'two' : 'three');
?>
<div class="gallery gallery-<?= $cols ?>">
  <?php foreach ($items as $i => $it):
    $alt = (string)($it['alt'] ?? $it['caption'] ?? $it['title'] ?? '原推配图');
    $isVideo = !empty($it['video']);
    $ratio = (string)($it['ratio'] ?? '');
  ?>
  <figure class="gallery-item<?= $isVideo ? ' is-video' : '' ?>">
    <?php if ($isVideo): ?>
    <div class="gallery-video<?= $ratio === 'portrait' ? ' is-portrait' : ($ratio === 'square' ? ' is-square' : '') ?>">
      <video controls playsinline preload="metadata"<?php if (!empty($it['src'])): ?> poster="<?= h(proto_res($site, (string)$it['src'])) ?>"<?php endif; ?>>
        <source src="<?= h(proto_res($site, (string)$it['video'])) ?>" type="video/mp4">
        你的浏览器暂不支持播放 MP4 视频。
      </video>
    </div>
    <?php else: ?>
    <button type="button" class="gallery-open" data-lightbox="<?= h($gid . '-' . $i) ?>" aria-label="放大查看：<?= h((string)($it['title'] ?? $alt)) ?>">
      <img src="<?= h(proto_res($site, (string)$it['src'])) ?>" alt="<?= h($alt) ?>" loading="lazy">
    </button>
    <dialog class="lightbox" id="<?= h($gid . '-' . $i) ?>" data-lightbox-dialog>
      <img src="<?= h(proto_res($site, (string)$it['src'])) ?>" alt="<?= h($alt) ?>">
      <p><?= h((string)($it['title'] ?? '')) ?><?php if (!empty($it['caption'])): ?> · <?= h((string)$it['caption']) ?><?php endif; ?></p>
    </dialog>
    <?php endif; ?>
    <?php if (!empty($it['title']) || !empty($it['caption'])): ?>
    <figcaption>
      <?php if (!empty($it['title'])): ?><b><?= h((string)$it['title']) ?></b><?php endif; ?>
      <?php if (!empty($it['caption'])): ?><span><?= h((string)$it['caption']) ?></span><?php endif; ?>
    </figcaption>
    <?php endif; ?>
  </figure>
  <?php endforeach; ?>
</div>
