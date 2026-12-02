<?php
/**
 * 金句大字引用：text 或 lines[] 二选一，可选 cite 出处、after[] 引后段落
 * tone: final 时渲染成结尾三行大字
 *
 * @var array $block
 */
$hasQuote = !empty($block['text']) || !empty($block['lines']);
$isFinal = ($block['tone'] ?? '') === 'final';
if (!$hasQuote && empty($block['after'])) return;
?>
<?php if ($hasQuote): ?>
<blockquote class="pullquote<?= $isFinal ? ' is-final' : '' ?>">
  <span class="pullquote-mark" aria-hidden="true">“</span>
  <?php if (!empty($block['lines'])): ?>
    <?php foreach ($block['lines'] as $line): ?><p><?= proto_inline((string)$line) ?></p><?php endforeach; ?>
  <?php else: ?>
  <p><?= proto_inline((string)$block['text']) ?></p>
  <?php endif; ?>
  <?php if (!empty($block['cite'])): ?><cite>—— <?= h((string)$block['cite']) ?></cite><?php endif; ?>
</blockquote>
<?php endif; ?>
<?php if (!empty($block['after'])): ?>
<div class="richtext pullquote-after">
  <?php foreach ($block['after'] as $p): ?><p><?= proto_inline((string)$p) ?></p><?php endforeach; ?>
</div>
<?php endif; ?>
