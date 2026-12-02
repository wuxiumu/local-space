<?php
/**
 * 首页：Hero + 按 content.json 的顺序渲染内容块
 *
 * @var array $site
 */
$data = proto_data($site, 'content');
$hero = $data['hero'] ?? [];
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
    <?php if (!empty($hero['meta'])): ?>
    <p class="hero-meta">
      <?php foreach ($hero['meta'] as $m): ?><span><?= h((string)$m) ?></span><?php endforeach; ?>
    </p>
    <?php endif; ?>
    <?php if (!empty($hero['actions'])): ?>
    <div class="hero-actions">
      <?php foreach ($hero['actions'] as $act): ?>
      <a class="btn btn-primary" href="<?= h((string)$act['href']) ?>"<?php if (!empty($act['external'])): ?> target="_blank" rel="noopener"<?php endif; ?>><?= h((string)($act['label'] ?? '')) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</header>

<?php foreach (($data['blocks'] ?? []) as $block) proto_block($site, $block); ?>
