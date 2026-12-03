<?php
/**
 * 站点外框：AI 时代生存笔记 · 米色纸面 + 衬线编辑部风
 *
 * @var array $site
 * @var string $view
 * @var string $content
 */
$home = proto_url($site);
$v = '?v=' . rawurlencode((string)($site['version'] ?? '0')); // 静态资源有 1h 缓存，版本号变更时自动穿透
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(proto_title() ?: (string)$site['title']) ?></title>
<meta name="description" content="<?= h((string)($site['desc'] ?? '')) ?>">
<link rel="stylesheet" href="<?= proto_url($site, 'assets/css/site.css') ?><?= $v ?>">
<link rel="icon" href="<?= proto_url($site, 'assets/img/infographic.svg') ?>">
<meta name="theme-color" content="#f5f0e8">
<meta property="og:type" content="article">
<meta property="og:title" content="<?= h(proto_title() ?: (string)$site['title']) ?>">
<meta property="og:description" content="<?= h((string)($site['desc'] ?? '')) ?>">
<?= proto_head_tags($view) ?>
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?= $home ?>"><span class="brand-mark">№</span> AI 时代生存笔记</a>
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
  <p class="foot-quote">整理自 Hussain Ibarra（@HussainIbarrim）长文 · 数字与判断均为作者说法，未经独立核实</p>
  <p class="foot-meta">
    原型站包 <code>sites/<?= h($site['id']) ?></code> · v<?= h((string)($site['version'] ?? '')) ?>
    · <a href="<?= proto_url($site, 'changelog') ?>">迭代记录</a>
  </p>
</footer>

<script defer src="<?= proto_url($site, 'assets/js/site.js') ?><?= $v ?>"></script>
<?= proto_foot_tags($view) ?>
</body>
</html>
