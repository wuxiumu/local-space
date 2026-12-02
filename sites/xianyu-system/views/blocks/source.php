<?php
/**
 * 来源与声明：读 data/source.json，展示作者、原文链接、抓取时间、数据快照
 *
 * @var array $site
 */
$src = proto_data($site, 'source');
$author = $src['author'] ?? [];
$stats = $src['stats'] ?? [];
?>
<div class="source">
  <?php if (!empty($author['name'])): ?>
  <a class="source-author" href="<?= h((string)($author['url'] ?? $src['url'])) ?>" target="_blank" rel="noopener">
    <?php if (!empty($author['avatar'])): ?><img src="<?= h(proto_res($site, (string)$author['avatar'])) ?>" alt="<?= h((string)($author['name'] ?? '作者')) ?> 头像"><?php endif; ?>
    <span>
      <b><?= h((string)$author['name']) ?></b><?php if (!empty($author['verified'])): ?><i class="verified" title="X 认证账号">✓</i><?php endif; ?>
      <small>@<?= h((string)($author['handle'] ?? '')) ?></small>
    </span>
  </a>
  <?php endif; ?>
  <dl class="source-facts">
    <div><dt>原文标题</dt><dd><?= h((string)($src['title'] ?? '')) ?></dd></div>
    <div><dt>发布</dt><dd><?= h((string)($src['published_at'] ?? $src['published'] ?? '')) ?></dd></div>
    <div><dt>数据快照</dt><dd><?= h(number_format((int)($stats['views'] ?? 0))) ?> 浏览 · <?= (int)($stats['likes'] ?? 0) ?> 赞 · <?= (int)($stats['bookmarks'] ?? 0) ?> 收藏 · <?= (int)($stats['retweets'] ?? 0) ?> 转发 <small><?= h((string)($src['stats_note'] ?? '')) ?></small></dd></div>
    <?php $raw = (string)($src['raw'] ?? 'data/raw/tweet.json'); ?>
    <div><dt>抓取</dt><dd><?= h((string)($src['fetched'] ?? '')) ?> <small>via <?= h((string)($src['fetched_via'] ?? '')) ?><?= $raw !== '' ? '，原始内容留在 <code>' . h($raw) . '</code>' : '' ?></small></dd></div>
  </dl>
  <div class="source-actions">
    <a class="btn btn-primary" href="<?= h((string)$src['url']) ?>" target="_blank" rel="noopener">在 X 上查看原文 ↗</a>
  </div>
  <?php if (!empty($src['license_note'])): ?><p class="source-note"><?= h((string)$src['license_note']) ?></p><?php endif; ?>
</div>
