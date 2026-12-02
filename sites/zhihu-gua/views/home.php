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
    <?php if (!empty($hero['actions'])): ?>
    <div class="hero-actions">
      <?php foreach ($hero['actions'] as $act):
        // href → 链接；action: copy-prompt → 复制按钮（走 api/prompt）
        if (!empty($act['href'])):
          $style = ($act['variant'] ?? '') === 'secondary' ? 'btn-ghost' : 'btn-primary';
        ?>
        <a class="btn <?= $style ?>" href="<?= h((string)$act['href']) ?>"<?php if (!empty($act['external'])): ?> target="_blank" rel="noopener"<?php endif; ?>><?= h((string)($act['label'] ?? '')) ?></a>
        <?php elseif (($act['action'] ?? '') === 'copy-prompt'): ?>
        <button class="btn btn-ghost" type="button" data-copy-prompt data-copy-url="<?= proto_url($site, 'api/prompt') ?>"><?= h((string)($act['label'] ?? '')) ?></button>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</header>

<?php foreach (($data['blocks'] ?? []) as $block) proto_block($site, $block); ?>
