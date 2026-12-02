<?php
/**
 * 吃瓜话题档案：topics[] {id, emoji, name, intro, questions[] {id, title, url, followers, answers, ans_count?, quote?, votes?, interpret?[]}}
 * 交互：版块标签吸顶、点击切换面板；点任意一颗瓜弹出速看窗（api/melon），窗内「进入详情页」跳 /gua?q=ID。
 * 无 JS 时退化为全部面板顺序展示，标签为锚点跳转。
 *
 * @var array $site
 * @var array $block
 */
if (empty($block['topics'])) return;
$num = static function ($n): string {
    $n = (int)$n;
    return $n >= 10000 ? rtrim(rtrim(number_format($n / 10000, 1), '0'), '.') . '万' : number_format($n);
};
?>
<div class="gua-search" role="search" aria-label="档案问题" hidden>
  <label for="guaSearch">搜索档案</label>
  <input id="guaSearch" type="search" placeholder="输入问题标题或版块关键词" aria-controls="guaSearchResults">
  <p class="gua-search-status" role="status"></p>
  <ul class="reading-links" id="guaSearchResults" hidden></ul>
</div>
<div class="gua-topics" data-melon-api="<?= h(proto_url($site, 'api/melon')) ?>">
  <nav class="gua-tabbar" aria-label="话题版块">
    <?php foreach ($block['topics'] as $i => $tp): ?>
    <a class="gua-tab" id="tab-<?= h((string)($tp['id'] ?? $i)) ?>" data-gua-tab="<?= h((string)($tp['id'] ?? $i)) ?>"
       href="#gp-<?= h((string)($tp['id'] ?? $i)) ?>">
      <?= h((string)($tp['emoji'] ?? '🍉')) ?> <?= h((string)($tp['name'] ?? '')) ?><i><?= count($tp['questions'] ?? []) ?></i>
    </a>
    <?php endforeach; ?>
  </nav>

  <?php foreach ($block['topics'] as $i => $tp): ?>
  <article class="gua-card gua-panel" id="gp-<?= h((string)($tp['id'] ?? $i)) ?>" data-gua-panel="<?= h((string)($tp['id'] ?? $i)) ?>">
    <header class="gua-head">
      <span class="gua-emoji"><?= h((string)($tp['emoji'] ?? '🍉')) ?></span>
      <h3><?= h((string)($tp['name'] ?? '')) ?></h3>
      <span class="gua-count"><?= count($tp['questions'] ?? []) ?> 个瓜</span>
    </header>
    <?php if (!empty($tp['intro'])): ?><p class="gua-intro"><?= proto_inline((string)$tp['intro']) ?></p><?php endif; ?>
    <ol class="gua-list">
      <?php foreach (($tp['questions'] ?? []) as $q):
        $meta = [];
        if (!empty($q['followers'])) $meta[] = $num($q['followers']) . ' 关注';
        if (!empty($q['answers'])) $meta[] = $num($q['answers']) . ' 回答';
        $detail = h(proto_url($site, 'gua')) . '?q=' . h((string)($q['id'] ?? ''));
      ?>
      <li class="gua-item"
          data-melon="<?= h((string)($q['id'] ?? '')) ?>"
          data-melon-title="<?= h((string)($q['title'] ?? '')) ?>"
          data-melon-topic="<?= h((string)($tp['emoji'] ?? '🍉')) ?> <?= h((string)($tp['name'] ?? '')) ?>"
          data-melon-url="<?= h((string)($q['url'] ?? '')) ?>"
          data-detail="<?= $detail ?>">
        <div class="gua-q-line">
          <a class="gua-q-link" href="<?= $detail ?>"><span class="gua-q-txt"><?= h((string)($q['title'] ?? '')) ?></span></a>
          <a class="gua-ext" href="<?= h((string)($q['url'] ?? '#')) ?>" target="_blank" rel="noopener">知乎原帖 ↗</a>
        </div>
        <?php if ($meta): ?><small class="gua-meta"><?= h(implode(' · ', $meta)) ?></small><?php endif; ?>
        <?php if (!empty($q['interpret'])): ?>
        <span class="gua-chips"><?php foreach ($q['interpret'] as $ang): ?><i><?= h((string)($ang['k'] ?? '')) ?></i><?php endforeach; ?></span>
        <?php endif; ?>
        <?php if (!empty($q['quote'])): ?>
        <blockquote class="gua-quote"><?= h((string)$q['quote']) ?>…<cite><?= !empty($q['votes']) ? '高赞 ' . h($num($q['votes'])) . ' 回答摘录' : '回答摘录' ?></cite></blockquote>
        <?php endif; ?>
        <button class="gua-hint" type="button" aria-haspopup="dialog" aria-controls="guaModal"
                aria-label="速看：<?= h((string)($q['title'] ?? '')) ?>">速看<?php if (!empty($q['ans_count'])): ?> · <?= (int)$q['ans_count'] ?> 条热答<?php endif; ?></button>
      </li>
      <?php endforeach; ?>
    </ol>
    <?php if (!empty($tp['more_url'])): ?>
    <p class="gua-more"><a href="<?= h((string)$tp['more_url']) ?>" target="_blank" rel="noopener">🔍 没吃够？在知乎搜更多「<?= h((string)($tp['more_label'] ?? $tp['name'] ?? '')) ?>」的瓜 →</a></p>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>

  <dialog class="gua-modal" id="guaModal" aria-labelledby="guaModalTitle">
    <button class="gua-modal-x" type="button" aria-label="关闭">×</button>
    <p class="gua-modal-topic" id="guaModalTopic"></p>
    <h3 class="gua-modal-title" id="guaModalTitle"></h3>
    <div class="gua-modal-body">
      <p class="gua-loading">正在加载摘录…</p>
    </div>
    <footer class="gua-modal-foot">
      <a class="btn btn-primary gua-modal-detail" href="#">进入详情页看全部热答 →</a>
      <a class="gua-modal-zhihu" href="#" target="_blank" rel="noopener">知乎原帖 ↗</a>
    </footer>
  </dialog>
</div>
