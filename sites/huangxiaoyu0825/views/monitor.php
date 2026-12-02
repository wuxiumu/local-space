<?php
/**
 * 数据监控页：一眼看清归档状态、是否落后于 X 主页、以及“数据有没有被同步更新”
 * 页面每 30 秒轮询 api/status.php，signature 变化即提示刷新（monitor.js）
 *
 * @var array $site
 */
require_once dirname(__DIR__) . '/lib.php';
$state = hx_sync_state($site);
$posts = hx_posts($site);
$cov = (array)($state['comments_coverage'] ?? []);
$types = (array)($state['types'] ?? []);
$gap = (int)($state['collected_count'] ?? count($posts)) - (int)($state['profile_tweet_count'] ?? count($posts));
$hoursSync = isset($state['synced_at_utc']) ? round((time() - (new DateTimeImmutable((string)$state['synced_at_utc']))->getTimestamp()) / 3600, 1) : null;
$hoursNewest = isset($state['newest_created_at_utc']) ? round((time() - (new DateTimeImmutable((string)$state['newest_created_at_utc']))->getTimestamp()) / 3600, 1) : null;
proto_title('数据监控 · ' . (string)$site['title']);
?>
<section class="mon-head block">
  <header class="block-head">
    <p class="kicker">MONITOR</p>
    <h2>数据更新监控</h2>
    <p class="sub">监测对象：<a href="https://x.com/huangxiaoyu0825" target="_blank" rel="noopener">https://x.com/huangxiaoyu0825</a>（黄小鱼｜生财有术）· 本页随同步批次自动反映最新状态</p>
  </header>

  <div class="live-banner" id="liveBanner" hidden>
    <b>🆕 检测到数据已更新</b>（最后同步 <span data-live-synced></span>），
    <button class="btn btn-primary btn-sm" type="button" data-reload>刷新页面</button>
  </div>

  <div class="mon-status" id="monStatus" data-status data-api="<?= h(proto_url($site, 'api/status')) ?>">
    <?php
    if ($gap > 0) {
        echo '<span class="dot dot-red"></span><div><b>落后 ' . $gap . ' 条</b><small>已归档条数少于 X 资料声明的帖文数，需要增量同步。</small></div>';
    } elseif ($hoursSync !== null && $hoursSync > 72) {
        echo '<span class="dot dot-amber"></span><div><b>同步已久</b><small>距上次同步已 ' . $hoursSync . ' 小时；该账号近日常发帖的话，可能存在未同步的新帖，建议增量同步。</small></div>';
    } else {
        echo '<span class="dot dot-green"></span><div><b>与最后同步一致</b><small>截至最后同步时点，已归档条数与 X 资料声明的帖文数一致（差距 ' . $gap . '）。X 主页之后是否又发了新帖，以下方「最后检查」为准。</small></div>';
    }
    ?>
  </div>
  <p class="mon-poll">本页每 30 秒检查一次数据变化 · 最后检查 <span id="pollTime" data-role="poll-time">—</span></p>
</section>

<section class="block">
  <header class="block-head"><h2>归档概览</h2></header>
  <div class="mon-grid">
    <div class="mon-cell"><small>已归档帖文</small><b><?= (int)($state['collected_count'] ?? count($posts)) ?></b>
      <p>资料声明 <?= (int)($state['profile_tweet_count'] ?? 0) ?> 条 · 差距 <?= $gap ?></p></div>
    <div class="mon-cell"><small>最后同步</small><b><?= h((string)($state['synced_at'] ?? '')) ?></b>
      <p><?= $hoursSync !== null ? '约 ' . $hoursSync . ' 小时前' : '时间未知' ?></p></div>
    <div class="mon-cell"><small>最新一条帖文</small><b><?= h((string)($state['newest_created_at'] ?? '')) ?></b>
      <p><code><?= h((string)($state['newest_post_id'] ?? '')) ?></code>
      <a href="https://x.com/huangxiaoyu0825/status/<?= h((string)($state['newest_post_id'] ?? '')) ?>" target="_blank" rel="noopener">在 X 打开 ↗</a></p></div>
    <div class="mon-cell"><small>归档起点</small><b><?= h((string)($state['oldest_created_at'] ?? '')) ?></b>
      <p><code><?= h((string)($state['oldest_post_id'] ?? '')) ?></code></p></div>
    <div class="mon-cell"><small>评论覆盖</small><b><?= (int)($cov['posts_comments_fetched'] ?? 0) ?> / <?= (int)($cov['posts_with_reply_count_gt_0'] ?? 0) ?> 帖</b>
      <p>已收集评论文本 <?= (int)($cov['comments_collected'] ?? 0) ?> 条；其余仅记录回复数，待后续批次</p></div>
    <div class="mon-cell"><small>媒体文件</small><b><?= (int)($state['media']['files_in_media_dir'] ?? 0) ?> 个</b>
      <p>头像 / 封面 / 配图 / 视频预览图（视频文件未下载）</p></div>
  </div>
  <p class="mon-types">类型分布：
    <?php foreach (['原创', '回复', '引用', '转帖'] as $t): ?>
    <span class="badge badge-<?= h(hx_type($t)[1]) ?>"><?= h($t) ?> <?= (int)($types[$t] ?? 0) ?></span>
    <?php endforeach; ?>
  </p>
</section>

<section class="block">
  <header class="block-head"><h2>判断“是否有数据更新”</h2></header>
  <ul>
    <li><b>权威口径：</b>X 无法被本机直接匿名轮询，所以“有没有新帖”以同步批次写回的
      <code>data/sync-state.json</code> 为准；本页状态即来自它。</li>
    <li><b>页面自检：</b>本站每 30 秒请求一次 <code>api/status</code>，用「最新帖 id + jsonl 行数 + 文件修改时间」组成签名；
      签名变化 = 有人跑了新的同步批次，页面会亮起 🆕 提示。</li>
    <li><b>人工核对：</b>打开 <a href="https://x.com/huangxiaoyu0825" target="_blank" rel="noopener">X 主页</a>
      对比最新帖 id 是否为 <code><?= h((string)($state['newest_post_id'] ?? '')) ?></code>；更大即落后，需要补同步。</li>
  </ul>
  <h3>补最新数据（同步步骤）</h3>
  <ol>
    <li>抓取接口执行：<code>search_posts_all</code>，query=<code>from:huangxiaoyu0825</code>，
      since_id=<code><?= h((string)($state['newest_post_id'] ?? '')) ?></code>，recency 排序，max_results≤25</li>
    <li>新帖追加进 <code>data/posts.jsonl</code>，更新 <code>data/sync-state.json</code> 游标与计数；新图放 <code>media/</code></li>
    <li>回到本页，🆕 亮起即代表数据已进页面；<a href="<?= proto_url($site, 'sync') ?>">完整说明</a></li>
  </ol>
  <p>机器可读状态：<a href="<?= proto_url($site, 'api/status') ?>" target="_blank" rel="noopener"><?= h(proto_url($site, 'api/status')) ?></a>（可被外部监控轮询）</p>
</section>

<script src="<?= proto_url($site, 'assets/js/monitor.js') ?>?v=<?= hx_ver($site, 'js/monitor.js') ?>"></script>
