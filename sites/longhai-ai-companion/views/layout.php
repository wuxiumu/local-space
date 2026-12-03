<?php
/**
 * 站点外框：<head> / 顶部导航 / 页面容器 / 页脚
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
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(proto_title() ?: (string)$site['title']) ?></title>
<meta name="description" content="<?= h((string)($site['desc'] ?? '')) ?>">
<meta property="og:type" content="article">
<meta property="og:title" content="<?= h(proto_title() ?: (string)$site['title']) ?>">
<meta property="og:description" content="<?= h((string)($site['desc'] ?? '')) ?>">
<link rel="icon" href="<?= proto_url($site, 'assets/img/favicon.svg') ?>" type="image/svg+xml">
<meta name="theme-color" content="#fbf6ee">
<link rel="stylesheet" href="<?= proto_url($site, 'assets/css/site.css') ?>">
<?= proto_head_tags($view) ?>
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?= $home ?>"><?= h((string)$site['title']) ?></a>
    <nav class="nav" data-nav aria-label="主导航">
      <?php foreach (($site['nav'] ?? []) as $item):
        $to = (string)($item['to'] ?? '');
        $isExternal = str_starts_with($to, '/p/') || str_starts_with($to, 'http');
        $isAnchor = str_starts_with($to, '#');
        $entry = (string)($site['entry'] ?? 'home');
        if ($isExternal) {
            $href = $to;
            $targetId = '';
            $isActive = false;
        } else {
            $href = $isAnchor ? $home . $to : ($to === $entry ? $home : proto_url($site, $to));
            $targetId = $isAnchor ? substr($to, 1) : ($to === $entry ? $to : '');
            $isActive = !$isAnchor && $to === $view && $targetId === '';
        }
      ?>
      <a href="<?= h($href) ?>"<?= $targetId !== '' ? ' data-nav-target="' . h($targetId) . '"' : '' ?><?= $isActive ? ' class="is-active"' : '' ?><?= $isExternal ? ' class="nav-cta"' : '' ?>><?= h((string)($item['label'] ?? $to)) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</header>

<main class="page"><?= $content ?></main>

<footer class="foot">
  <p class="foot-note">配套实践：<a href="/p/companion-games/">打开「高质量陪伴小游戏合集」HTML 互动页 →</a></p>
  <p class="foot-meta">
    原型站包 <code>sites/<?= h($site['id']) ?></code> · v<?= h((string)($site['version'] ?? '')) ?>
    · <a href="<?= proto_url($site, 'changelog') ?>">迭代记录</a>
  </p>
</footer>

<script src="<?= proto_url($site, 'assets/js/site.js') ?>" defer></script>
<?= proto_foot_tags($view) ?>
</body>
</html>
