<?php
/**
 * 站点外框：顶部导航 / 页脚。全站统一标注数据来源与最后同步时间。
 *
 * @var array $site
 * @var string $view
 * @var string $content
 */
require_once dirname(__DIR__) . '/lib.php';
$home = proto_url($site);
$state = hx_sync_state($site);
$syncedAt = (string)($state['synced_at'] ?? '');
$syncedShort = $syncedAt !== '' ? preg_replace('/\s*\(.*\)$/', '', $syncedAt) : '未知';
$collected = (int)($state['collected_count'] ?? count(hx_posts($site)));
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(proto_title() ?: (string)$site['title']) ?></title>
<meta name="description" content="<?= h((string)($site['desc'] ?? '')) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= h(proto_title() ?: (string)$site['title']) ?>">
<meta property="og:description" content="<?= h((string)($site['desc'] ?? '')) ?>">
<meta name="theme-color" content="#ff5c6c">
<link rel="icon" href="<?= h(proto_res($site, 'media/avatar_400x400.jpg')) ?>">
<link rel="stylesheet" href="<?= proto_url($site, 'assets/css/site.css') ?>?v=<?= hx_ver($site, 'css/site.css') ?>">
<?= proto_head_tags($view) ?>
</head>
<body class="view-<?= h($view) ?>">
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?= $home ?>">
      <img class="brand-avatar" src="<?= h(proto_res($site, 'media/avatar_400x400.jpg')) ?>" alt="">
      黄小鱼 · X 档案
    </a>
    <nav class="nav" data-nav>
      <?php foreach (($site['nav'] ?? []) as $item):
        $to = (string)($item['to'] ?? '');
        $isAnchor = str_starts_with($to, '#');
        $entry = (string)($site['entry'] ?? 'home');
        $href = $isAnchor ? $home . $to : ($to === $entry ? $home : proto_url($site, $to));
        $targetId = $isAnchor ? substr($to, 1) : ($to === $entry ? $to : '');
        $isActive = !$isAnchor && $to === $view && $targetId === '';
      ?>
      <a href="<?= h($href) ?>"<?= $targetId !== '' ? ' data-nav-target="' . h($targetId) . '"' : '' ?><?= $isActive ? ' class="is-active"' : '' ?>><?= h((string)($item['label'] ?? $to)) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</header>

<main class="page"><?= $content ?></main>

<footer class="foot">
  <p class="foot-meta">
    数据来自 <a href="https://x.com/huangxiaoyu0825" target="_blank" rel="noopener">X @huangxiaoyu0825</a>
    · 已归档 <?= $collected ?> 条 · 最后同步 <?= h($syncedShort) ?>（Asia/Shanghai）
    · <a href="<?= proto_url($site, 'sync') ?>">同步说明</a>
    · <a href="<?= proto_url($site, 'changelog') ?>">迭代记录</a>
  </p>
  <p class="foot-sub">本页为只读快照，帖子著作权归原作者；后续将持续同步更新本站数据。</p>
</footer>

<script defer src="<?= proto_url($site, 'assets/js/site.js') ?>?v=<?= hx_ver($site, 'js/site.js') ?>"></script>
<?= proto_foot_tags($view) ?>
</body>
</html>
