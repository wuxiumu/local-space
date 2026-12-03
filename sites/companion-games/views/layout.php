<?php
/**
 * 高质量陪伴小游戏合集外框
 *
 * @var array $site
 * @var string $view
 * @var string $content
 */
$home = proto_url($site);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
<title><?= h(proto_title() ?: (string)$site['title']) ?></title>
<meta name="description" content="<?= h((string)($site['desc'] ?? '')) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= h(proto_title() ?: (string)$site['title']) ?>">
<meta property="og:description" content="<?= h((string)($site['desc'] ?? '')) ?>">
<link rel="icon" href="<?= proto_url($site, 'assets/img/favicon.svg') ?>" type="image/svg+xml">
<meta name="theme-color" content="#fffbf2">
<link rel="stylesheet" href="<?= proto_url($site, 'assets/css/site.css') ?>">
<?= proto_head_tags($view) ?>
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?= $home ?>">
      <span class="brand-badge" aria-hidden="true">☀️</span>
      <span><?= h((string)$site['title']) ?></span>
    </a>
    <nav class="nav" aria-label="站点导航">
      <a href="<?= $home ?>"<?= $view === 'home' ? ' class="is-active"' : '' ?>>小游戏乐园</a>
      <a href="/p/longhai-ai-companion/">深度解读原文</a>
      <a href="<?= proto_url($site, 'changelog') ?>"<?= $view === 'changelog' ? ' class="is-active"' : '' ?>>迭代记录</a>
    </nav>
  </div>
</header>

<main class="page"><?= $content ?></main>

<footer class="foot">
  <p class="foot-note">育儿第一性原理：注意力全在孩子身上 + 双方有真实的来回互动。用屏幕拉近距离，而不是把孩子交给屏幕。</p>
  <p class="foot-meta">
    陪伴系列原型站 <code>sites/<?= h($site['id']) ?></code> · v<?= h((string)($site['version'] ?? '')) ?>
    · <a href="/p/longhai-ai-companion/">阅读配套深度解读站</a>
    · <a href="<?= proto_url($site, 'changelog') ?>">迭代记录</a>
  </p>
</footer>

<script src="<?= proto_url($site, 'assets/js/site.js') ?>" defer></script>
<?= proto_foot_tags($view) ?>
</body>
</html>
