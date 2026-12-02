<?php
/**
 * 认知投降光谱：stages[] {name, en, level, desc}，三段节点点击切换下方详情；note[] 是补充段落
 *
 * @var array $block
 */
if (empty($block['stages'])) return;
$stages = array_values($block['stages']);
?>
<div class="spectrum" data-spectrum>
  <div class="spectrum-stages">
    <?php foreach ($stages as $i => $st): ?>
    <button type="button" class="spectrum-node<?= $i === 0 ? ' is-on' : '' ?>" data-spectrum-node="<?= $i ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>">
      <span class="spectrum-dot" aria-hidden="true"></span>
      <span class="spectrum-name"><?= h((string)($st['name'] ?? '')) ?></span>
      <span class="spectrum-en"><?= h((string)($st['en'] ?? '')) ?></span>
      <span class="spectrum-level"><?= h((string)($st['level'] ?? '')) ?></span>
    </button>
    <?php endforeach; ?>
  </div>
  <div class="spectrum-panel">
    <?php foreach ($stages as $i => $st): ?>
    <p class="spectrum-desc<?= $i === 0 ? ' is-on' : '' ?>" data-spectrum-desc="<?= $i ?>"><?= proto_inline((string)($st['desc'] ?? '')) ?></p>
    <?php endforeach; ?>
  </div>
</div>
<?php if (!empty($block['note'])): ?>
<div class="richtext spectrum-note">
  <?php foreach ($block['note'] as $p): ?><p><?= proto_inline((string)$p) ?></p><?php endforeach; ?>
</div>
<?php endif; ?>
