<?php
/**
 * 同步说明：数据来源、目录结构、覆盖情况、再同步方法
 *
 * @var array $site
 */
require_once dirname(__DIR__) . '/lib.php';
$state = hx_sync_state($site);
$posts = hx_posts($site);
$types = (array)($state['types'] ?? []);
$cov = (array)($state['comments_coverage'] ?? []);
proto_title('同步说明 · ' . (string)$site['title']);
?>
<section class="block" id="about">
  <header class="block-head">
    <p class="kicker">DATA SOURCE</p>
    <h2>数据来自哪里</h2>
  </header>
  <p>本站全部帖文与图片来自 X 账号
  <a href="https://x.com/huangxiaoyu0825" target="_blank" rel="noopener">https://x.com/huangxiaoyu0825</a>（黄小鱼｜生财有术）的公开内容，
  通过抓取接口全量归档后存放在本站点包的 <code>data/</code> 目录，页面只读展示、不做改写。
  后续会继续同步新数据，本页面上的<strong>「最后同步」时间与条数以 <code>data/sync-state.json</code> 为准</strong>。</p>
  <ul>
    <li>最后同步：<?= h((string)($state['synced_at'] ?? '')) ?></li>
    <li>已归档帖文：<?= (int)($state['collected_count'] ?? count($posts)) ?> 条
      （原创 <?= (int)($types['原创'] ?? 0) ?> · 回复 <?= (int)($types['回复'] ?? 0) ?> ·
      引用 <?= (int)($types['引用'] ?? 0) ?> · 转帖 <?= (int)($types['转帖'] ?? 0) ?>）</li>
    <li>时间范围：<?= h((string)($state['oldest_created_at'] ?? '')) ?> — <?= h((string)($state['newest_created_at'] ?? '')) ?></li>
    <li>最新帖 id：<code><?= h((string)($state['newest_post_id'] ?? '')) ?></code></li>
  </ul>
</section>

<section class="block" id="files">
  <header class="block-head">
    <p class="kicker">LAYOUT</p>
    <h2>数据文件与页面</h2>
  </header>
  <ul>
    <li><code>data/posts.jsonl</code> — 每行一条帖文（正文、指标、媒体、评论快照），页面数据的唯一来源</li>
    <li><code>data/sync-state.json</code> — 同步游标与覆盖率，补增量时用 <code>since_id</code></li>
    <li><code>data/profile.json</code> — 账号资料（页面展示用）</li>
    <li><code>media/</code> — 头像、封面、帖文配图与视频预览图（经 <code>media/&lt;file&gt;</code> 路由访问）</li>
    <li><code>index.md / profile.md / posts/*.md</code> — 抓取时生成的 Markdown 原始档，便于人工核对</li>
    <li>页面：<code>/</code> 帖文流 · <code>/post?id=&lt;id&gt;</code> 帖文详情 · <code>/changelog</code> 迭代记录</li>
  </ul>
</section>

<section class="block" id="coverage">
  <header class="block-head">
    <p class="kicker">KNOWN GAPS</p>
    <h2>当前已知限制</h2>
  </header>
  <ul>
    <li>评论仅同步了互动最高帖的部分文本：已抓取评论帖 <?= (int)($cov['posts_comments_fetched'] ?? 0) ?> 条 / 有回复的帖
      <?= (int)($cov['posts_with_reply_count_gt_0'] ?? 0) ?> 条；其余仅记录回复数，后续批次补全。</li>
    <li>视频只保存了预览图与链接，未下载视频文件。</li>
    <li>账号公开指标（粉丝数等）为抓取时点的快照，实时数字以 X 主页为准。</li>
  </ul>
</section>

<section class="block" id="resync">
  <header class="block-head">
    <p class="kicker">HOW TO UPDATE</p>
    <h2>后续怎么同步</h2>
  </header>
  <ol>
    <li>用抓取接口拉增量：<code>from:huangxiaoyu0825</code> + <code>since_id=<?= h((string)($state['newest_post_id'] ?? '')) ?></code>（recency 排序）。</li>
    <li>把新帖按同一字段结构追加进 <code>data/posts.jsonl</code>，并更新 <code>data/sync-state.json</code> 的游标与计数。</li>
    <li>新图放入 <code>media/</code>，帖内 <code>local_file</code> 指向 <code>media/</code> 路径即可，页面自动生效。</li>
    <li>长文（article）帖：页面按正文里的空白行占位还原插图位置（例：置顶帖 9 图 = 题图 1 + 占位 8）；后续同步若能保留原文 blocks 结构（文本/图片块先后），位置就是完全精确的。</li>
    <li>在 <code>/changelog</code> 记一笔版本改动。</li>
  </ol>
  <p>页面本身不需要为同步改代码：所有展示都由 <code>data/posts.jsonl</code> 驱动。</p>
</section>
