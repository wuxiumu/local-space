<?php
/**
 * 瓜田详情：/gua?q=<问题ID>
 * 站内看该问题的多维解读 + 热门回答摘录合集；知乎原帖作为出口链接。
 *
 * @var array $site
 */
require_once dirname(__DIR__) . '/lib/catalog.php';
$qid = gua_question_id($_GET['q'] ?? null);
$num = static function ($n): string {
    $n = (int)$n;
    return $n >= 10000 ? rtrim(rtrim(number_format($n / 10000, 1), '0'), '.') . '万' : number_format($n);
};
if ($qid === null) {
    http_response_code(404);
    echo '<div class="gua-missing"><h2>这颗瓜不存在</h2><p>问题 ID 无效，<a href="' . h(proto_url($site)) . '">回瓜田</a>再挑一个。</p></div>';
    return;
}
$entry = gua_catalog_find($site, $qid);
if ($entry === null) {
    http_response_code(404);
    echo '<div class="gua-missing"><h2>这颗瓜不存在或已被摘掉</h2><p><a href="' . h(proto_url($site)) . '">回瓜田</a>看看别的。</p></div>';
    return;
}
$found = $entry['question'];
$topic = $entry['topic'];
$answers = proto_data($site, 'answers');
proto_title((string)$found['title'] . ' · ' . $site['title']);
$ans = ($answers[$qid]['answers'] ?? []);
?>
<div class="gua-detail">
  <p class="gua-crumb"><a href="<?= h(proto_url($site, 'home')) ?>#gp-<?= h(rawurlencode((string)$topic['id'])) ?>">返回<?= h((string)($topic['name'] ?? '话题版块')) ?></a></p>
  <h1 class="gua-d-title"><?= h((string)$found['title']) ?></h1>
  <p class="gua-d-meta">
    <?php $meta = [];
    if (!empty($found['followers'])) $meta[] = $num($found['followers']) . ' 关注';
    if (!empty($found['answers'])) $meta[] = $num($found['answers']) . ' 回答';
    if ($ans) $meta[] = '本站收录 ' . count($ans) . ' 条热答';
    if ($meta) echo h(implode(' · ', $meta)); ?>
  </p>
  <p class="gua-d-actions">
    <a class="btn btn-primary" href="<?= h((string)$found['url']) ?>" target="_blank" rel="noopener">去知乎看全部回答 ↗</a>
  </p>

  <?php if (!empty($found['interpret'])): ?>
  <section class="gua-angles">
    <h2>本站解读</h2>
    <?php foreach ($found['interpret'] as $ang): ?>
    <div class="gua-angle"><b><?= h((string)($ang['k'] ?? '')) ?></b><span><?= proto_inline((string)($ang['v'] ?? '')) ?></span></div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <section class="gua-answers">
    <h2>热门回答摘录</h2>
    <?php if (!$ans): ?><p class="gua-intro">本站暂未收录摘录，可前往知乎原帖阅读。</p><?php endif; ?>
    <?php foreach ($ans as $i => $a): ?>
    <article class="gua-ans">
      <div class="gua-ans-head">
        <span class="gua-ans-no"><?= $i + 1 ?></span>
        <b><?= h((string)($a['author'] ?? '匿名')) ?></b>
        <small>高赞 <?= h($num($a['votes'] ?? 0)) ?><?= !empty($a['comments']) ? ' · ' . h((string)$a['comments']) . ' 评论' : '' ?></small>
      </div>
      <p><?= h((string)($a['text'] ?? '')) ?>…</p>
    </article>
    <?php endforeach; ?>
  </section>

  <?php
  $neighbors = [];
  foreach ($topic['questions'] as $question) {
      if ((string)$question['id'] === $qid) continue;
      $neighbors[] = ['label' => (string)$question['title'], 'view' => 'gua', 'query' => ['q' => (string)$question['id']]];
      if (count($neighbors) === 3) break;
  }
  if ($neighbors) proto_block($site, [
      'type' => 'reading-links',
      'id' => 'related',
      'title' => '同版块继续读',
      'groups' => [['links' => $neighbors]],
  ]);
  ?>

  <p class="gua-footnote">摘录截取自公开回答，观点归答主本人；本页仅作索引与导读。</p>
</div>
