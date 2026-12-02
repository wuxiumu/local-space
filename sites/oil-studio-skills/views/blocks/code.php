<?php
/**
 * 代码 / 提示词块：file 指向 data/<file>（单层文件名），原文照录展示
 * 顶部条显示字数、行数、语言与「复制全文」按钮；long=true 时限高滚动（SKILL.md 这类长文）
 * 复制走本页 DOM（assets/js/site.js 的 [data-copy-code]），不依赖接口
 *
 * @var array $site
 * @var array $block
 */
$name = (string)($block['file'] ?? '');
if ($name === '') return;
$text = rtrim(proto_text($site, $name), "\r\n");
$chars = preg_match_all('/\S/u', $text);
$lines = substr_count($text, "\n") + 1;
?>
<div class="codebox<?= !empty($block['long']) ? ' is-long' : '' ?>">
  <div class="codebox-bar">
    <span class="codebox-stat"><?= (int)$chars ?> 字 · <?= (int)$lines ?> 行<?php if (!empty($block['lang'])): ?> · <?= h((string)$block['lang']) ?><?php endif; ?></span>
    <button class="btn btn-primary btn-sm" type="button" data-copy-code>复制全文</button>
  </div>
  <pre class="codebox-body"><code><?= h($text) ?></code></pre>
</div>
