<?php
/**
 * 首页：Hero（第一页开场）+ 七个章节（正文栏 | 图示栏 双栏）+ 金句分隔 + 尾部内容块
 * 数据只来自 data/content.json；图示渲染委托 views/blocks/figure.php
 *
 * @var array $site
 */
$data = proto_data($site, 'content');
proto_title('AI 时代如何在未来十年保持竞争力');
$hero = $data['hero'] ?? [];
$sections = $data['sections'] ?? [];
$pulls = [];
foreach (($data['pulls'] ?? []) as $pq) $pulls[(string)($pq['after'] ?? '')][] = (string)($pq['text'] ?? '');
$figFile = $site['dir'] . '/views/blocks/figure.php';
?>
<header class="hero" id="home">
  <div class="hero-top">
    <span class="hero-kicker"><?= h((string)($hero['kicker'] ?? '')) ?></span>
    <span class="hero-pager"><?= h((string)($hero['pager'] ?? '')) ?></span>
  </div>
  <h1 class="hero-title">
    <?php foreach (($hero['title'] ?? []) as $line): ?><span><?= h((string)$line) ?></span><?php endforeach; ?>
  </h1>
  <?php if (!empty($hero['tagline'])): ?><p class="hero-tagline"><?= h((string)$hero['tagline']) ?></p><?php endif; ?>
  <?php foreach (($hero['lede'] ?? []) as $p): ?><p class="hero-lede"><?= proto_inline((string)$p) ?></p><?php endforeach; ?>
  <?php if (!empty($hero['actions'])): ?>
  <div class="hero-actions">
    <?php foreach ($hero['actions'] as $act):
      $href = (string)($act['href'] ?? '');
      if ($href === '') continue;
      if ($href[0] === '#') $href = proto_url($site) . $href;
    ?>
    <a class="btn<?= str_starts_with((string)($act['href'] ?? ''), '#') ? ' btn-ghost' : ' btn-primary' ?>"
       href="<?= h($href) ?>"<?php if (!empty($act['external'])): ?> target="_blank" rel="noopener"<?php endif; ?>><?= h((string)($act['label'] ?? '')) ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</header>

<?php foreach ($sections as $sec): ?>
<section class="sec" id="<?= h((string)($sec['id'] ?? '')) ?>">
  <div class="sec-text">
    <p class="sec-kicker"><b><?= h((string)($sec['num'] ?? '')) ?></b> / <?= h((string)($sec['tag'] ?? '')) ?></p>
    <h2 class="sec-title">
      <?php foreach (($sec['heading'] ?? []) as $line): ?><span><?= h((string)$line) ?></span><?php endforeach; ?>
    </h2>
    <?php if (!empty($sec['lede'])): ?><p class="sec-lede"><?= proto_inline((string)$sec['lede']) ?></p><?php endif; ?>
    <?php foreach (($sec['paragraphs'] ?? []) as $p): ?><p class="sec-p"><?= proto_inline((string)$p) ?></p><?php endforeach; ?>
  </div>
  <div class="sec-figs">
    <?php foreach (($sec['figures'] ?? []) as $fig) echo proto_capture($figFile, ['site' => $site, 'fig' => $fig]); ?>
  </div>
</section>
<?php foreach (($pulls[(string)($sec['id'] ?? '')] ?? []) as $pq): ?>
<blockquote class="pull"><p><?= h($pq) ?></p></blockquote>
<?php endforeach; ?>
<?php endforeach; ?>

<?php foreach (($data['blocks'] ?? []) as $block) proto_block($site, $block); ?>
