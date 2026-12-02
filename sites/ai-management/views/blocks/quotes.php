<?php
/**
 * 金句墙：大号衬线引文 + 出处锚点
 *
 * @var array $block
 */
?>
<div class="quotes">
  <?php foreach (($block['items'] ?? []) as $q): ?>
  <figure class="quote">
    <blockquote><?= h((string)($q['text'] ?? '')) ?></blockquote>
    <figcaption>—— <a href="<?= h((string)($q['to'] ?? '#fulltext')) ?>"><?= h((string)($q['from'] ?? '')) ?></a></figcaption>
  </figure>
  <?php endforeach; ?>
</div>
