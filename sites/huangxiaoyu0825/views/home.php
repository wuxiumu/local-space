<?php
/**
 * 首页（小红书风格）：账号主页卡 + 瀑布流笔记卡
 * 卡片有图取第一张做封面；无图生成文字封面。类型切换 / 搜索 / 无限下拉由 site.js 处理。
 *
 * @var array $site
 */
require_once dirname(__DIR__) . '/lib.php';
$posts = hx_posts($site);
$state = hx_sync_state($site);
$profile = hx_profile($site);
$typeCounts = (array)($state['types'] ?? []);
$detailBase = proto_url($site, 'post');
$xBase = 'https://x.com/huangxiaoyu0825/status/';
$avatarSrc = proto_res($site, (string)($profile['avatar'] ?? 'media/avatar_400x400.jpg'));

// 文字封面配色（小红书系暖色板，按 id 轮换）
$coverPal = ['#ff5c6c', '#ff8a4a', '#f0a13a', '#d95fa7', '#5b8cff', '#3dc9a9', '#a56bff', '#f4627a'];

$totals = ['like' => 0, 'view' => 0];
foreach ($posts as $p) {
    $m = $p['public_metrics'] ?? [];
    $totals['like'] += (int)($m['like_count'] ?? 0);
    $totals['view'] += (int)($m['impression_count'] ?? 0);
}
?>
<header class="xprofile" id="profile">
  <div class="xprofile-banner"><img src="<?= h(proto_res($site, (string)$profile['banner'])) ?>" alt="封面" loading="lazy"></div>
  <div class="xprofile-body">
    <div class="xp-top">
      <img class="xp-avatar" src="<?= h($avatarSrc) ?>" alt="头像">
      <a class="xp-follow" href="<?= h((string)$profile['url']) ?>" target="_blank" rel="noopener">在 X 关注</a>
    </div>
    <div class="xp-id">
      <h1 class="xp-name"><?= h((string)$profile['display_name']) ?><?php if (!empty($profile['verified'])): ?><span class="xp-verified" title="已认证">✓</span><?php endif; ?></h1>
      <p class="xp-handle">@<?= h((string)$profile['username']) ?> · 注册于 <?= h((string)$profile['registered']) ?>
        <?php if (!empty($profile['website'])): ?> · <a href="<?= h((string)$profile['website']) ?>" target="_blank" rel="noopener"><?= h((string)parse_url((string)$profile['website'], PHP_URL_HOST)) ?></a><?php endif; ?>
      </p>
    </div>
    <div class="xp-bio"><?php foreach ((array)($profile['bio'] ?? []) as $line): ?><p><?= h((string)$line) ?></p><?php endforeach; ?></div>
    <ul class="xp-stats">
      <li><b><?= number_format((int)($profile['metrics']['followers'] ?? 0)) ?></b><span>粉丝</span></li>
      <li><b><?= number_format((int)($profile['metrics']['following'] ?? 0)) ?></b><span>关注</span></li>
      <li><b><?= number_format((int)($profile['metrics']['posts'] ?? count($posts))) ?></b><span>笔记</span></li>
      <li><b><?= number_format($totals['like']) ?></b><span>获赞</span></li>
      <li><b><?= $totals['view'] >= 10000 ? round($totals['view'] / 10000, 1) . ' 万' : number_format($totals['view']) ?></b><span>浏览</span></li>
    </ul>
    <div class="source-bar" role="note">
      <span class="source-icon">📡</span>
      <span>本页数据来自 <a href="https://x.com/huangxiaoyu0825" target="_blank" rel="noopener">https://x.com/huangxiaoyu0825</a>，为只读归档快照；
      最后同步 <b><?= h((string)($state['synced_at'] ?? '')) ?></b>，后续会持续同步这里的数据。</span>
    </div>
  </div>
</header>

<section class="stream" id="stream">
  <div class="xtabs" data-chips>
    <button class="xtab is-active" type="button" data-filter="all">全部 <small><?= count($posts) ?></small></button>
    <?php foreach (['原创', '回复', '引用', '转帖'] as $t): ?>
    <button class="xtab" type="button" data-filter="<?= h($t) ?>"><?= h($t) ?> <small><?= (int)($typeCounts[$t] ?? 0) ?></small></button>
    <?php endforeach; ?>
    <input class="search" type="search" data-search placeholder="搜索帖文" aria-label="搜索帖文">
  </div>
  <p class="stream-count" data-count>共 <b><?= count($posts) ?></b> 篇笔记，按发布时间从新到旧（Asia/Shanghai）。</p>

  <div class="masonry" data-list data-api="<?= h(proto_url($site, 'api/post')) ?>">
  <?php foreach ($posts as $p):
      [$typeLabel, $typeCls] = hx_type($p['type'] ?? '原创');
      $m = $p['public_metrics'] ?? [];
      $date = hx_time($p['created_at'] ?? null);
      $media = (array)($p['media'] ?? []);
      $photo = null;
      foreach ($media as $x) { if (($x['type'] ?? '') !== 'video' && !empty($x['local_file'])) { $photo = $x; break; } }
      $video = null;
      foreach ($media as $x) { if (($x['type'] ?? '') === 'video') { $video = $x; break; } }
      $imgCount = count(array_filter($media, fn($x) => ($x['type'] ?? '') !== 'video'));
      $full = (string)($p['text'] ?? '');
      $title = hx_excerpt($full, 56);
      $coverText = hx_excerpt($full, 88);
      $hash = (int)substr((string)$p['id'], -2);
      $bg = $coverPal[$hash % count($coverPal)];
      $shape = ['a', 'b', 'c'][$hash % 3];
      $md = substr($date, 5, 5);   // MM-DD
  ?>
  <article class="note-card type-<?= h($typeCls) ?>" data-card data-type="<?= h($p['type'] ?? '原创') ?>"
           data-search="<?= h(mb_strtolower($date . ' ' . $typeLabel . ' ' . $full)) ?>">
    <?php /* 点卡片默认弹窗预览（modal.js 拦截）；无 JS / 新窗口打开仍直达详情 */ ?>
    <a class="note-link" href="<?= h($detailBase) ?>?id=<?= h((string)$p['id']) ?>">
      <div class="note-cover">
        <?php if ($photo || $video):
            $src = proto_res($site, (string)(($photo ?? $video)['local_file'] ?? ''));
        ?>
          <img src="<?= h($src) ?>" alt="" loading="lazy">
          <?php if (!$photo && $video): ?><span class="cover-play">▶</span><?php endif; ?>
          <?php if ($imgCount > 1): ?><span class="cover-multi">图 ×<?= $imgCount ?></span><?php endif; ?>
        <?php else: ?>
          <div class="cover-text cover-<?= h($shape) ?>" style="--cover-bg: <?= h($bg) ?>"><span><?= h($coverText) ?></span></div>
        <?php endif; ?>
        <span class="cover-badge badge-<?= h($typeCls) ?>"><?= h($typeLabel) ?></span>
      </div>
      <div class="note-body"><p class="note-title"><?= h($title) ?></p></div>
    </a>
    <div class="note-foot">
      <span class="note-author"><img src="<?= h($avatarSrc) ?>" alt=""><?= h((string)$profile['display_name']) ?></span>
      <span class="note-meta">
        <time><?= h($md) ?></time><i class="note-like">♥ <?= (int)($m['like_count'] ?? 0) ?></i>
        <a class="note-more" href="<?= h($detailBase) ?>?id=<?= h((string)$p['id']) ?>" title="打开详情全文">更多 →</a>
      </span>
    </div>
  </article>
  <?php endforeach; ?>
  </div>

  <div class="stream-more" aria-live="polite">
    <button class="btn btn-ghost" type="button" data-load-more>加载更多</button>
    <span class="stream-hint" data-scroll-hint>↓ 下拉自动加载更多</span>
  </div>
  <div data-sentinel aria-hidden="true"></div>
  <p class="stream-empty" data-empty hidden>没有符合条件的帖文。</p>
</section>

<section class="block" id="sync">
  <header class="block-head">
    <p class="kicker">ABOUT</p>
    <h2>这个站点是什么</h2>
  </header>
  <p>这是对 X 账号 <a href="https://x.com/huangxiaoyu0825" target="_blank" rel="noopener">@huangxiaoyu0825（黄小鱼｜生财有术）</a>
  公开帖文的本地归档浏览页，共 <b><?= count($posts) ?></b> 条（原创 <?= (int)($typeCounts['原创'] ?? 0) ?> · 回复 <?= (int)($typeCounts['回复'] ?? 0) ?> ·
  引用 <?= (int)($typeCounts['引用'] ?? 0) ?> · 转帖 <?= (int)($typeCounts['转帖'] ?? 0) ?>），时间均为北京时间。</p>
  <p>数据来自 <a href="https://x.com/huangxiaoyu0825" target="_blank" rel="noopener">https://x.com/huangxiaoyu0825</a>，
  最后同步 <b><?= h((string)($state['synced_at'] ?? '')) ?></b>；之后还会持续同步更新。页面仍在迭代优化，如发现展示问题可在
  <a href="<?= proto_url($site, 'changelog') ?>">迭代记录</a> 里查看改动计划。</p>
  <p><a href="<?= proto_url($site, 'sync') ?>">同步与数据说明 →</a> · <a href="<?= proto_url($site, 'monitor') ?>">数据监控 →</a></p>
</section>

<script src="<?= proto_url($site, 'assets/js/lightbox.js') ?>?v=<?= hx_ver($site, 'js/lightbox.js') ?>"></script>
<script src="<?= proto_url($site, 'assets/js/modal.js') ?>?v=<?= hx_ver($site, 'js/modal.js') ?>"></script>
