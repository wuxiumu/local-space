<?php
/**
 * 站点外框：<head> / 顶部导航 / 页面容器 / 页脚
 * 视图里可用：$site（清单）、$view（当前视图名）、$content（视图输出）
 *
 * @var array $site
 * @var string $view
 * @var string $content
 */
$src = proto_data($site, 'source');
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
<meta name="theme-color" content="#f5efe6">
<link rel="icon" href="<?= proto_url($site, 'assets/img/infographic.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= proto_url($site, 'assets/css/site.css') ?>">
<?= proto_head_tags($view) ?>
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?= $home ?>"><?= h((string)$site['title']) ?></a>
    <nav class="nav" data-nav>
      <?php foreach (($site['nav'] ?? []) as $item):
        $to = (string)($item['to'] ?? '');
        $isAnchor = str_starts_with($to, '#');
        $entry = (string)($site['entry'] ?? 'home');
        $href = $isAnchor ? $home . $to : ($to === $entry ? $home : proto_url($site, $to));
        // 入口页上的锚点和入口视图本身都由脚本按滚动位置高亮；其它视图（如迭代记录）按视图名高亮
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
  <p class="foot-note"><?= h((string)($src['license_note'] ?? '')) ?></p>
  <p class="foot-meta">
    原型站包 <code>sites/<?= h($site['id']) ?></code> · v<?= h((string)($site['version'] ?? '')) ?>
    · <a href="<?= proto_url($site, 'changelog') ?>">迭代记录</a>
  </p>
</footer>

<script src="<?= proto_url($site, 'assets/js/site.js') ?>" defer></script>
<?= proto_foot_tags($view) ?>
</body>
</html>
