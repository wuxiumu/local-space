<?php
/**
 * 首页：Hero + 双层视图
 *  默认「本站解读」：只展示本站编辑层（总纲 / 四象限 / 十五策速查 / 红线 / 清单 / 反馈）；
 *  「原文对照」：左=本站解读层、右=原稿层（origin=original 的纯 Markdown 原文）。
 *
 * @var array $site
 */
$data = proto_data($site, 'content');
$hero = $data['hero'] ?? [];
$ours = [];
$orig = [];
foreach (($data['blocks'] ?? []) as $block) {
    $isOrig = (($block['origin'] ?? '') === 'original' && ($block['id'] ?? '') !== 'quotes');
    if ($isOrig) { $orig[] = $block; } else { $ours[] = $block; }
}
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
        if (!empty($act['href'])): ?>
        <a class="btn btn-primary" href="<?= h((string)$act['href']) ?>"<?php if (!empty($act['external'])): ?> target="_blank" rel="noopener"<?php endif; ?>><?= h((string)($act['label'] ?? '')) ?></a>
        <?php elseif (($act['action'] ?? '') === 'copy-prompt'): ?>
        <button class="btn btn-ghost" type="button" data-copy-prompt data-copy-url="<?= proto_url($site, 'api/prompt') ?>"><?= h((string)($act['label'] ?? '')) ?></button>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</header>

<?php if ($orig): ?>
<div class="viewbar" role="group" aria-label="阅读视图">
  <div class="viewbar-seg">
    <button type="button" class="vbtn is-on" data-view-btn="read">本站解读</button>
    <button type="button" class="vbtn" data-view-btn="compare">原文对照 ⇄</button>
  </div>
  <p class="viewbar-note">默认只看本站的解读与十五策话术速查；点「原文对照」左右并排看我们和纯 Markdown 原稿。</p>
</div>
<?php endif; ?>

<section class="layers<?= $orig ? '' : ' no-orig' ?>" data-layers data-site-id="<?= h((string)$site['id']) ?>" data-view="read">
  <div class="layer layer-ours">
    <?php if ($orig): ?><div class="layer-cap">本站解读层</div><?php endif; ?>
    <?php foreach ($ours as $block) proto_block($site, $block); ?>
  </div>
  <?php if ($orig): ?>
  <div class="layer layer-orig">
    <div class="layer-cap">原稿留档层 <small>逐字快照 · 未做润色</small></div>
    <?php foreach ($orig as $block) proto_block($site, $block); ?>
  </div>
  <?php endif; ?>
</section>
