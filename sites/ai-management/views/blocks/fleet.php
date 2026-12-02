<?php
/**
 * 3000 Agent 思想实验：点阵画布 + 规模切换 + 三个扎心的数字
 * 画布交互在 assets/js/site.js（data-fleet），无 JS 时退化为静态说明，不影响阅读
 *
 * @var array $block
 */
$scales = $block['scales'] ?? [];
$facts = $block['facts'] ?? [];
$max = $scales ? max(array_map(fn($s) => (int)$s['n'], $scales)) : 3000;
?>
<div class="fleet">
  <div class="fleet-stage" data-fleet data-fleet-default="<?= (int)($scales[3]['n'] ?? $max) ?>">
    <canvas data-fleet-canvas aria-label="3000 个 Agent 的点阵示意图" role="img"></canvas>
    <div class="fleet-hud">
      <b data-fleet-n>0</b><span>AGENTS</span>
    </div>
    <p class="fleet-hint">移动光标 —— 你能照亮的，只有注意力所及的一小片</p>
  </div>

  <?php if ($scales): ?>
  <div class="fleet-scales">
    <?php foreach ($scales as $i => $s): ?>
    <button type="button" class="scale-btn<?= $i === count($scales) - 1 ? ' is-on' : '' ?>"
            data-scale="<?= (int)$s['n'] ?>" data-desc="<?= h((string)($s['desc'] ?? '')) ?>">
      <b><?= number_format((int)$s['n']) ?></b><span><?= h((string)($s['label'] ?? '')) ?></span>
    </button>
    <?php endforeach; ?>
  </div>
  <p class="fleet-scaledesc" data-fleet-desc><?= h((string)($scales[count($scales) - 1]['desc'] ?? '')) ?></p>
  <?php endif; ?>

  <?php if ($facts): ?>
  <ul class="fleet-facts">
    <?php foreach ($facts as $f): ?>
    <li><b><?= h((string)$f['num']) ?></b><span><?= h((string)$f['text']) ?></span></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>

  <?php if (!empty($block['note'])): ?><p class="fleet-note"><?= proto_inline((string)$block['note']) ?></p><?php endif; ?>
</div>
