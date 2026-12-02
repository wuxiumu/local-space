<?php
/**
 * 步骤：steps[] {title, desc}，可选 tip_label + tip
 *
 * @var array $block
 */
if (empty($block['steps'])) return;
?>
<ol class="steps">
  <?php foreach ($block['steps'] as $i => $step): ?>
  <li>
    <span class="step-num" aria-hidden="true"><?= $i + 1 ?></span>
    <div class="step-body">
      <h3><?= h((string)($step['title'] ?? '')) ?></h3>
      <?php if (!empty($step['desc'])): ?><p><?= proto_inline((string)$step['desc']) ?></p><?php endif; ?>
    </div>
  </li>
  <?php endforeach; ?>
</ol>
<?php if (!empty($block['tip'])): ?>
<p class="tip"><b><?= h((string)($block['tip_label'] ?? '提示')) ?></b><?= h((string)$block['tip']) ?></p>
<?php endif; ?>
