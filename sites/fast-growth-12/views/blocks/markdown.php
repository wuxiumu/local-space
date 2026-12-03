<?php
/**
 * 纯 Markdown 原文块：严格按 data/<file> 展示，支持「阅读视图 / 纯 MD 源码」切换与一键复制
 *
 * @var array $site
 * @var array $block
 */
$file = (string)($block['file'] ?? 'original.md');
$raw  = trim(proto_text($site, $file));
$chars = preg_match_all('/\S/u', $raw);
$lines = preg_split('/\r\n|\n|\r/', $raw);

// 轻量 Markdown 渲染（标题 / 无序列表 / 段落），不改写原文一字
$html = [];
$inList = false;
$closeList = function () use (&$html, &$inList) {
    if ($inList) {
        $html[] = '</ul>';
        $inList = false;
    }
};
foreach ($lines as $ln) {
    $t = trim($ln);
    if ($t === '') {
        $closeList();
        continue;
    }
    if (preg_match('/^(#{1,3})\s+(.+)$/u', $t, $m)) {
        $closeList();
        $lvl = strlen($m[1]);
        $tag = $lvl === 1 ? 'h2' : ($lvl === 2 ? 'h3' : 'h4');
        $html[] = '<' . $tag . '>' . h($m[2]) . '</' . $tag . '>';
    } elseif (preg_match('/^[-*]\s+(.+)$/u', $t, $m)) {
        if (!$inList) {
            $html[] = '<ul>';
            $inList = true;
        }
        $html[] = '<li>' . h($m[1]) . '</li>';
    } else {
        $closeList();
        $html[] = '<p>' . h($t) . '</p>';
    }
}
$closeList();
$copyUrl = proto_url($site, 'api/raw');
?>
<div class="md-card" data-md-card>
  <div class="md-bar">
    <span class="md-stat">纯 Markdown 原文 · 共 <?= $chars ?> 字</span>
    <div class="md-actions">
      <button class="btn btn-sm" type="button" data-md-toggle>查看 MD 源码</button>
      <button class="btn btn-primary btn-sm" type="button" data-copy-md data-copy-url="<?= h($copyUrl) ?>">复制 Markdown 原文</button>
    </div>
  </div>
  <article class="md-rendered" data-md-rendered>
    <?= implode("\n", $html) ?>
  </article>
  <pre class="md-source" data-md-source hidden><?= h($raw) ?></pre>
</div>
