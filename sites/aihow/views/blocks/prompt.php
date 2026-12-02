<?php
/**
 * 提示词卡片：读 file 指向的 data 文本文件，按【】小节分块展示；「复制全文」走 api/prompt
 *
 * @var array $site
 * @var array $block
 */
$text = trim(proto_text($site, (string)($block['file'] ?? 'prompt.md')));
$sections = [];          // [['title' => '', 'lines' => []], ['title' => '【…】', 'lines' => [...]], ...]
$idx = -1;
foreach (preg_split('/\r\n|\n|\r/', $text) as $ln) {
    if (preg_match('/^【.+】/u', $ln)) {
        $sections[] = ['title' => $ln, 'lines' => []];
        $idx++;
        continue;
    }
    if ($idx < 0) {
        $sections[] = ['title' => '', 'lines' => []];
        $idx = 0;
    }
    $sections[$idx]['lines'][] = $ln;
}
$chars = preg_match_all('/\S/u', $text);     // 非空白字符数
$base = (string)($block['id'] ?? 'prompt');
?>
<div class="prompt" data-prompt>
  <div class="prompt-bar">
    <span class="prompt-stat">全文 <?= $chars ?> 字 · <?= count($sections) ?> 段</span>
    <button class="btn btn-primary btn-sm" type="button" data-copy-prompt data-copy-url="<?= proto_url($site, 'api/prompt') ?>">复制全文</button>
  </div>
  <article class="prompt-body">
    <?php foreach ($sections as $i => $sec): ?>
    <section class="prompt-sec" id="<?= h($base) ?>-s<?= $i + 1 ?>">
      <?php if ($sec['title'] !== ''): ?>
      <h3><?= h($sec['title']) ?></h3>
      <?php else: ?>
      <h3 class="is-muted">开场：画面与主体</h3>
      <?php endif; ?>
      <pre><?= h(implode("\n", $sec['lines'])) ?></pre>
    </section>
    <?php endforeach; ?>
  </article>
</div>
