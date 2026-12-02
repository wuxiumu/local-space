<?php
/**
 * 来源与声明：读 data/source.json（本站自定义版：来源是 X 长文的转载信息图，无抓取统计）
 *
 * @var array $site
 */
$src = proto_data($site, 'source');
$author = (array)($src['author'] ?? []);
?>
<div class="source">
  <?php if (!empty($author['name'])): ?>
  <a class="source-author" href="<?= h((string)($author['url'] ?? ($src['url'] ?? ''))) ?>" target="_blank" rel="noopener">
    <span><b><?= h((string)$author['name']) ?></b><small>@<?= h((string)($author['handle'] ?? '')) ?></small></span>
  </a>
  <?php endif; ?>
  <dl class="source-facts">
    <div><dt>原文标题</dt><dd><?= h((string)($src['title'] ?? '')) ?></dd></div>
    <div><dt>原文链接</dt><dd><a href="<?= h((string)($src['url'] ?? '')) ?>" target="_blank" rel="noopener"><?= h((string)($src['url'] ?? '')) ?></a></dd></div>
    <div><dt>整理方式</dt><dd>逐条转写自两页信息图（原件快照 <code>data/raw/</code>）· <?= h((string)($src['fetched'] ?? '')) ?></dd></div>
  </dl>
  <?php if (!empty($src['note'])): ?><p class="source-note"><?= h((string)$src['note']) ?></p><?php endif; ?>
</div>
