<?php
/**
 * 来源与声明：读 data/source.json，展示原文作者、译者、原文链接、抓取时间、数据快照
 *
 * @var array $site
 */
$src = proto_data($site, 'source');
$original = $src['original'] ?? [];
$author = $src['author'] ?? [];
$stats = $src['stats'] ?? [];
?>
<div class="source">
  <div class="source-people">
    <?php if (!empty($original['name'])): ?>
    <a class="source-author" href="<?= h((string)($original['url'] ?? '#')) ?>" target="_blank" rel="noopener">
      <span>
        <b><?= h((string)$original['name']) ?></b>
        <small>@<?= h((string)($original['handle'] ?? '')) ?> · <?= h((string)($original['role'] ?? '')) ?></small>
      </span>
    </a>
    <?php endif; ?>
    <?php if (!empty($author['name'])): ?>
    <a class="source-author" href="<?= h((string)($author['url'] ?? $src['url'])) ?>" target="_blank" rel="noopener">
      <?php if (!empty($author['avatar'])): ?><img src="<?= h(proto_res($site, (string)$author['avatar'])) ?>" alt=""><?php endif; ?>
      <span>
        <b><?= h((string)$author['name']) ?></b><?php if (!empty($author['verified'])): ?><i class="verified" title="X 认证账号">✓</i><?php endif; ?>
        <small>@<?= h((string)($author['handle'] ?? '')) ?> · <?= h((string)($author['role'] ?? '')) ?></small>
      </span>
    </a>
    <?php endif; ?>
  </div>
  <dl class="source-facts">
    <div><dt>原文标题</dt><dd><?= h((string)($src['title'] ?? '')) ?></dd></div>
    <div><dt>发布</dt><dd><?= h((string)($src['published_at'] ?? $src['published'] ?? '')) ?></dd></div>
    <div><dt>数据快照</dt><dd><?= h(number_format((int)($stats['views'] ?? 0))) ?> 浏览 · <?= h(number_format((int)($stats['likes'] ?? 0))) ?> 赞 · <?= h(number_format((int)($stats['bookmarks'] ?? 0))) ?> 收藏 · <?= h(number_format((int)($stats['retweets'] ?? 0))) ?> 转发 <small><?= h((string)($src['stats_note'] ?? '')) ?></small></dd></div>
    <div><dt>抓取</dt><dd><?= h((string)($src['fetched'] ?? '')) ?> <small>via <?= h((string)($src['fetched_via'] ?? '')) ?>，原始响应留在 <code>data/raw/tweet.json</code></small></dd></div>
  </dl>
  <div class="source-actions">
    <?php if (!empty($src['article_url'])): ?>
    <a class="btn btn-primary" href="<?= h((string)$src['article_url']) ?>" target="_blank" rel="noopener">在 X 上读中文全文 ↗</a>
    <?php endif; ?>
    <a class="btn btn-ghost" href="<?= h((string)$src['url']) ?>" target="_blank" rel="noopener">推荐推文 ↗</a>
  </div>
  <?php if (!empty($src['license_note'])): ?><p class="source-note"><?= h((string)$src['license_note']) ?></p><?php endif; ?>
</div>
