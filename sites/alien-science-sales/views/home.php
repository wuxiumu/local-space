<?php
/**
 * 首页：Hero（数据来自 data/content.json 的 hero，支持 chips）+ 按顺序渲染内容块
 *
 * @var array $site
 */
$data = proto_data($site, 'content');
$hero = $data['hero'] ?? [];
proto_title((string)($hero['title'] ?? $site['title']));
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
    <?php if (!empty($hero['subtitle'])): ?><p class="hero-sub"><?= proto_inline((string)$hero['subtitle']) ?></p><?php endif; ?>
    <?php if (!empty($hero['chips'])): ?>
    <ul class="hero-chips">
      <?php foreach ($hero['chips'] as $chip): ?><li><?= h((string)$chip) ?></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if (!empty($hero['actions'])): ?>
    <div class="hero-actions">
      <?php foreach ($hero['actions'] as $act):
        $href = (string)($act['href'] ?? '');
        if ($href === '') continue;
        $isAnchor = str_starts_with($href, '#');
      ?>
      <a class="btn <?= $isAnchor ? 'btn-ghost' : 'btn-primary' ?>" href="<?= h($href) ?>"<?= !empty($act['external']) ? ' target="_blank" rel="noopener"' : '' ?>><?= h((string)($act['label'] ?? '')) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</header>

<?php foreach (($data['blocks'] ?? []) as $block) proto_block($site, $block); ?>
