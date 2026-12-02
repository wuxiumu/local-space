<?php
/**
 * 首页：Hero + 按 content.json 的顺序渲染内容块
 *
 * @var array $site
 */
$data = proto_data($site, 'content');
$src = proto_data($site, 'source');
$hero = $data['hero'] ?? [];
$stats = $src['stats'] ?? [];
$author = $src['author'] ?? [];
?>
<header class="hero" id="home">
  <?php if (!empty($hero['cover'])): ?>
  <div class="hero-cover">
    <img src="<?= h(proto_res($site, (string)$hero['cover'])) ?>" alt="<?= h((string)($hero['cover_alt'] ?? '')) ?>">
  </div>
  <?php endif; ?>
  <div class="hero-body">
    <?php if (!empty($hero['kicker'])): ?><p class="hero-kicker"><?= h((string)$hero['kicker']) ?></p><?php endif; ?>
    <h1 class="hero-title"><?= h((string)($hero['title'] ?? $site['title'])) ?></h1>
    <?php if (!empty($hero['subtitle'])): ?><p class="hero-sub"><?= h((string)$hero['subtitle']) ?></p><?php endif; ?>

    <div class="hero-meta">
      <?php if (!empty($author['name'])): ?>
      <a class="hero-author" href="<?= h((string)($author['url'] ?? $src['url'])) ?>" target="_blank" rel="noopener">
        <?php if (!empty($author['avatar'])): ?><img src="<?= h(proto_res($site, (string)$author['avatar'])) ?>" alt=""><?php endif; ?>
        <span><?= h((string)$author['name']) ?> <small>@<?= h((string)($author['handle'] ?? '')) ?></small></span>
      </a>
      <?php endif; ?>
      <?php if (!empty($src['published'])): ?><span><?= h((string)$src['published']) ?> 发布</span><?php endif; ?>
      <span class="hero-stats" title="<?= h((string)($src['stats_note'] ?? '')) ?>">
        浏览 <?= h(number_format((int)($stats['views'] ?? 0))) ?>
        · 赞 <?= (int)($stats['likes'] ?? 0) ?>
        · 收藏 <?= (int)($stats['bookmarks'] ?? 0) ?>
      </span>
    </div>

    <?php if (!empty($hero['actions'])): ?>
    <div class="hero-actions">
      <?php foreach ($hero['actions'] as $act):
        $label = h((string)($act['label'] ?? ''));
        if (!empty($act['href'])): ?>
        <a class="btn btn-primary" href="<?= h((string)$act['href']) ?>"<?php if (!empty($act['external'])): ?> target="_blank" rel="noopener"<?php endif; ?>><?= $label ?></a>
        <?php elseif (($act['action'] ?? '') === 'copy-prompt'): ?>
        <button class="btn btn-ghost" type="button" data-copy-prompt data-copy-url="<?= proto_url($site, 'api/prompt') ?>"><?= $label ?></button>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</header>

<?php foreach (($data['blocks'] ?? []) as $block) proto_block($site, $block); ?>
