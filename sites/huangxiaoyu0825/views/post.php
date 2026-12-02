<?php
/**
 * 帖文详情：/p/<id>/post?post_id=<数字id>（或 ?id=）
 * 只按 id 白名单查已归档数据，不拼任何文件路径。
 *
 * @var array $site
 */
require_once dirname(__DIR__) . '/lib.php';
$in = proto_input();
$pid = preg_replace('/\D/', '', (string)($in['post_id'] ?? $in['id'] ?? ''));
$posts = hx_posts($site);
$byId = [];
foreach ($posts as $i => $p) {
    $byId[(string)$p['id']] = [$i, $p];
}
if ($pid === '' || !isset($byId[$pid])) {
    proto_title('帖文不存在');
    echo '<section class="block"><h2>没有找到这条帖文</h2><p>它可能尚未同步，或链接中的 id 不对。</p>'
        . '<p><a href="' . h(proto_url($site)) . '">← 返回帖文流</a></p></section>';
    return;
}
[$idx, $p] = $byId[$pid];
$m = $p['public_metrics'] ?? [];
[$typeLabel, $typeCls] = hx_type($p['type'] ?? '原创');
$state = hx_sync_state($site);
$detailBase = proto_url($site, 'post');
// 列表按新→旧排列：前一条更新，后一条更早
$newer = $posts[$idx - 1] ?? null;
$older = $posts[$idx + 1] ?? null;
proto_title((string)($p['article_title'] ?? hx_excerpt($p['text'] ?? '', 30)) . ' · ' . ($site['title'] ?? ''));
?>
<nav class="post-nav">
  <a href="<?= h(proto_url($site)) ?>">← 返回帖文流</a>
  <span>
    <?php if ($newer): ?><a href="<?= h($detailBase) ?>?id=<?= h((string)$newer['id']) ?>" title="更新一条">↑</a><?php endif; ?>
    <?php if ($older): ?><a href="<?= h($detailBase) ?>?id=<?= h((string)$older['id']) ?>" title="更早一条">↓</a><?php endif; ?>
  </span>
</nav>

<article class="post-detail type-<?= h($typeCls) ?>">
  <header class="post-head">
    <div class="post-head-main">
      <h1 class="post-title"><?= h((string)($p['article_title'] ?? hx_excerpt($p['text'] ?? '', 60))) ?></h1>
      <p class="post-meta">
        <span class="badge badge-<?= h($typeCls) ?>"><?= h($typeLabel) ?></span>
        <time datetime="<?= h((string)($p['created_at'] ?? '')) ?>"><?= h(hx_time($p['created_at'] ?? null)) ?></time>
        · <a href="https://x.com/huangxiaoyu0825" target="_blank" rel="noopener">@huangxiaoyu0825</a>
      </p>
      <p class="post-metrics">
        ♡ <?= (int)($m['like_count'] ?? 0) ?> · ⟲ <?= (int)($m['retweet_count'] ?? $m['repost_count'] ?? 0) ?> ·
        💬 <?= (int)($m['reply_count'] ?? 0) ?> · 引用 <?= (int)($m['quote_count'] ?? 0) ?> ·
        🔖 <?= (int)($m['bookmark_count'] ?? 0) ?> · 👁 <?= number_format((int)($m['impression_count'] ?? 0)) ?>
      </p>
    </div>
    <span class="post-actions">
      <button class="btn btn-ghost btn-sm" type="button" id="posterBtn">🖼 分享海报</button>
      <a class="btn btn-primary btn-sm" href="<?= h((string)($p['url'] ?? '')) ?>" target="_blank" rel="noopener">在 X 查看原文 ↗</a>
    </span>
  </header>

  <?php foreach ((array)($p['referenced_tweets'] ?? []) as $ref):
      $rid = (string)($ref['id'] ?? '');
      if ($rid === '') continue;
      $known = isset($byId[$rid]);
  ?>
  <p class="post-ref">
    <?= ($ref['type'] ?? '') === 'retweeted' ? '转帖自' : (($ref['type'] ?? '') === 'quoted' ? '引用自' : '回复') ?>
    帖 <a href="<?= $known ? h($detailBase) . '?id=' . h($rid) : 'https://x.com/i/status/' . h($rid) ?>"<?= $known ? '' : ' target="_blank" rel="noopener"' ?>><?= h($rid) ?></a>
    <?= $known ? '' : '<small>（未在本批归档中）</small>' ?>
  </p>
  <?php endforeach; ?>

  <?php [$bodyHtml, $inline] = hx_body_mixed($site, $p); ?>
  <?php /* 长文按正文空行占位把插图放回文中；普通帖图片仍按 X 原生“文下图后”网格展示 */ ?>
  <div class="post-body<?= $inline ? ' has-inline' : '' ?>"<?= $inline ? ' data-gallery' : '' ?>>
    <?= $bodyHtml ?>
    <?php if (($p['text_source'] ?? '') === 'article.plain_text'): ?>
    <p class="post-source-tag">※ 本文为 X 长文（article）正文快照<?= $inline ? '，插图位置按原文占位还原' : '' ?>。</p>
    <?php endif; ?>
  </div>

  <?php
  $media = [];
  if (!$inline) {
      foreach ((array)($p['media'] ?? []) as $x) {
          $src = !empty($x['local_file'])
              ? proto_res($site, (string)$x['local_file'])
              : (string)($x['preview_image_url'] ?: ($x['url'] ?: ''));
          if ($src === '') continue;
          $media[] = ['src' => $src, 'video' => ($x['type'] ?? '') === 'video', 'href' => (string)($p['url'] ?? '')];
      }
  }
  if ($media): ?>
  <?php /* 1 张大图、2-4 两列、5+ 三列方形网格；点任意图全屏查看（lightbox.js） */ ?>
  <div class="post-media" data-gallery data-count="<?= count($media) ?>">
    <?php foreach ($media as $i => $x): ?>
    <button class="media-item" type="button" data-lb-index="<?= $i ?>" data-href="<?= h($x['href']) ?>"<?= $x['video'] ? ' data-video="1"' : '' ?>
            aria-label="放大查看第 <?= $i + 1 ?> 张图">
      <img src="<?= h($x['src']) ?>" alt="帖文配图 <?= $i + 1 ?>" loading="lazy">
      <?php if ($x['video']): ?><span class="media-play">▶</span><?php endif; ?>
    </button>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php
  $comments = (array)($p['comments'] ?? []);
  $cov = $p['comments_coverage'] ?? [];
  ?>
  <section class="post-comments">
    <h2>回复 <?php if ($comments): ?><small>（已同步 <?= count($comments) ?> 条<?= ($cov['status'] ?? '') === 'partial' ? '，部分' : '' ?>）</small><?php endif; ?></h2>
    <?php if ($comments): ?>
      <?php foreach ($comments as $c): ?>
      <div class="comment">
        <p class="comment-head">
          <a href="https://x.com/<?= h((string)($c['author_username'] ?? '')) ?>" target="_blank" rel="noopener"><?= h((string)($c['author_name'] ?? '匿名')) ?></a>
          <small>@<?= h((string)($c['author_username'] ?? '')) ?> · <?= h(hx_time($c['created_at'] ?? null)) ?> · ♡ <?= (int)($c['public_metrics']['like_count'] ?? 0) ?></small>
        </p>
        <div class="comment-body"><?= hx_body($c['text'] ?? '') ?></div>
      </div>
      <?php endforeach; ?>
      <?php if ((int)($cov['expected_reply_count'] ?? 0) > count($comments)): ?>
      <p class="comments-note">接口显示回复共 <?= (int)$cov['expected_reply_count'] ?> 条，其余评论文本将在后续同步批次补全。</p>
      <?php endif; ?>
    <?php elseif ((int)($m['reply_count'] ?? 0) > 0): ?>
      <p class="comments-note">该帖有 <?= (int)$m['reply_count'] ?> 条回复，评论文本尚未同步（当前批次只收录了互动最高帖的部分评论），后续会补到这里。</p>
    <?php else: ?>
      <p class="comments-note">该帖没有回复。</p>
    <?php endif; ?>
  </section>

  <footer class="post-foot">
    <p>本条快照来自 <a href="https://x.com/huangxiaoyu0825" target="_blank" rel="noopener">https://x.com/huangxiaoyu0825</a>
    · 最后同步 <?= h((string)($state['synced_at'] ?? '')) ?> · 后续会持续同步。</p>
  </footer>
</article>

<img id="posterAvatar" src="<?= h(proto_res($site, 'media/avatar_400x400.jpg')) ?>" alt="" hidden>
<div class="poster-modal" id="posterModal" hidden role="dialog" aria-label="分享海报">
  <div class="poster-box">
    <header class="poster-bar">
      <b>分享海报</b>
      <button class="poster-close" type="button" aria-label="关闭">×</button>
    </header>
    <div class="poster-view"><img id="posterPreview" alt="分享海报预览"></div>
    <footer class="poster-bar">
      <a class="btn btn-primary btn-sm" id="posterDownload" href="#">下载 PNG</a>
      <span class="poster-tip">海报含本页二维码，扫码直达这条帖文</span>
    </footer>
  </div>
</div>

<script src="<?= proto_url($site, 'assets/js/lightbox.js') ?>?v=<?= hx_ver($site, 'js/lightbox.js') ?>"></script>
<script src="<?= proto_url($site, 'assets/js/vendor/qrcode.min.js') ?>?v=<?= hx_ver($site, 'js/vendor/qrcode.min.js') ?>"></script>
<script src="<?= proto_url($site, 'assets/js/poster.js') ?>?v=<?= hx_ver($site, 'js/poster.js') ?>"></script>
