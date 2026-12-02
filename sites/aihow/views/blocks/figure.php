<?php
/**
 * 图示卡渲染片段（经 proto_capture 调用，拿 $site + $fig），对应原信息图的「图 x」卡片。
 * variant：quote 引用卡 / statement 声明卡 / tags 词条卡 / rows 对照行 / timeline 时间线 /
 *          split 左右分栏 / numbered 编号长条 / path 升级路径 / market 利基公式 /
 *          trio 三连卡（横排）/ stack 三连卡（竖排）/ bullets 要点卡
 * tone：beige 米 / rose 粉 / sage 灰绿 / lavender 淡紫；note 小字注一律落在卡外。
 *
 * @var array $site
 * @var array $fig
 */
$variant = (string)($fig['variant'] ?? 'rows');
$tone = (string)($fig['tone'] ?? 'beige');
$label = (string)($fig['label'] ?? '');
$title = (string)($fig['title'] ?? '');
$cap = (string)($fig['cap'] ?? '');
$note = (string)($fig['note'] ?? '');
$outside = in_array($variant, ['split', 'trio', 'stack'], true); // 这三类「图 x」标在卡外的页面上
?>
<div class="fig figv-<?= h($variant) ?>">
  <?php if ($outside && ($label !== '' || $cap !== '')): ?>
  <p class="fig-cap"><span class="fig-label"><?= h($label) ?></span><?php if ($cap !== ''): ?> <?= h($cap) ?><?php endif; ?></p>
  <?php endif; ?>

  <div class="fig-card<?= $outside ? '' : ' tone-' . h($tone) ?>">
    <?php if (!$outside && $label !== ''): ?><p class="fig-label"><?= h($label) ?></p><?php endif; ?>

    <?php if ($variant === 'quote'): ?>
      <?php if ($title !== ''): ?><h3 class="fig-title"><?= h($title) ?></h3><?php endif; ?>
      <blockquote class="fig-quote"><?= h((string)($fig['text'] ?? '')) ?></blockquote>
      <?php if (!empty($fig['by'])): ?><p class="fig-by"><?= h((string)$fig['by']) ?></p><?php endif; ?>

    <?php elseif ($variant === 'statement'): ?>
      <?php if ($title !== ''): ?><h3 class="fig-title"><?= h($title) ?></h3><?php endif; ?>
      <p class="fig-text"><?= h((string)($fig['text'] ?? '')) ?></p>

    <?php elseif ($variant === 'tags'): ?>
      <?php if ($title !== ''): ?><h3 class="fig-title left"><?= h($title) ?></h3><?php endif; ?>
      <ul class="fig-chips"><?php foreach (($fig['tags'] ?? []) as $t): ?><li><?= h((string)$t) ?></li><?php endforeach; ?></ul>

    <?php elseif ($variant === 'rows'): ?>
      <?php if ($title !== ''): ?><h3 class="fig-title left"><?= h($title) ?></h3><?php endif; ?>
      <div class="fig-rows">
        <?php foreach (($fig['rows'] ?? []) as $row): ?>
        <div class="fig-row"><b><?= h((string)($row['k'] ?? '')) ?></b><span><?= h((string)($row['v'] ?? '')) ?></span></div>
        <?php endforeach; ?>
      </div>

    <?php elseif ($variant === 'timeline'): ?>
      <?php if ($title !== ''): ?><h3 class="fig-title left"><?= h($title) ?></h3><?php endif; ?>
      <ol class="fig-tl">
        <?php foreach (($fig['items'] ?? []) as $it): ?>
        <li>
          <span class="tl-year"><?= h((string)($it['year'] ?? '')) ?></span>
          <b class="tl-name"><?= h((string)($it['name'] ?? '')) ?></b>
          <span class="tl-desc"><?= h((string)($it['desc'] ?? '')) ?></span>
        </li>
        <?php endforeach; ?>
      </ol>

    <?php elseif ($variant === 'split'): ?>
      <div class="fig-split-row">
        <?php foreach (($fig['panels'] ?? []) as $p): ?>
        <div class="split-panel tone-<?= h((string)($p['tone'] ?? 'beige')) ?>">
          <p class="sp-k"><?= h((string)($p['k'] ?? '')) ?></p>
          <p class="sp-t<?= !empty($p['strong']) ? ' is-strong' : '' ?>"><?= h((string)($p['t'] ?? '')) ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($fig['bottom'])): ?>
      <div class="split-bottom tone-sage">
        <p class="sp-k"><?= h((string)($fig['bottom']['label'] ?? '')) ?></p>
        <p class="sp-t is-strong"><?= h((string)($fig['bottom']['text'] ?? '')) ?></p>
      </div>
      <?php endif; ?>

    <?php elseif ($variant === 'numbered'): ?>
      <?php if ($title !== ''): ?><h3 class="fig-title left"><?= h($title) ?></h3><?php endif; ?>
      <ol class="fig-steps">
        <?php foreach (($fig['items'] ?? []) as $it): ?>
        <li>
          <span class="fs-no"><?= h((string)($it['no'] ?? '')) ?></span>
          <div class="fs-body">
            <h4><?= h((string)($it['title'] ?? '')) ?></h4>
            <?php foreach (($it['paragraphs'] ?? []) as $p): ?><p><?= h((string)$p) ?></p><?php endforeach; ?>
            <?php if (!empty($it['footnote'])): ?><p class="fs-note"><?= h((string)$it['footnote']) ?></p><?php endif; ?>
          </div>
        </li>
        <?php endforeach; ?>
      </ol>

    <?php elseif ($variant === 'path'): ?>
      <?php if ($title !== ''): ?><h3 class="fig-title left"><?= h($title) ?></h3><?php endif; ?>
      <ol class="path-steps">
        <?php foreach (($fig['steps'] ?? []) as $st): ?>
        <li>
          <b><?= h((string)($st['title'] ?? '')) ?></b>
          <?php if (!empty($st['sub'])): ?><span><?= h((string)$st['sub']) ?></span><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ol>

    <?php elseif ($variant === 'market'): ?>
      <?php if ($title !== ''): ?><h3 class="fig-title left"><?= h($title) ?></h3><?php endif; ?>
      <div class="fig-formula">
        <span class="fm-side"><?php foreach (($fig['formula']['parts'] ?? []) as $i => $part): ?><?php if ($i): ?><i>+</i><?php endif; ?><span class="fm-part"><?= h((string)$part) ?></span><?php endforeach; ?></span>
        <span class="fm-tail"><i>=</i><span class="fm-result"><?= h((string)($fig['formula']['result'] ?? '')) ?></span></span>
      </div>
      <?php foreach (($fig['paragraphs'] ?? []) as $p): ?><p class="fig-text left"><?= h((string)$p) ?></p><?php endforeach; ?>
      <div class="fig-matrix">
        <?php foreach (($fig['matrix'] ?? []) as $row): ?>
        <div class="mx-row">
          <b><?= h((string)($row['label'] ?? '')) ?></b>
          <?php foreach (($row['cells'] ?? []) as $c): ?><span><?= h((string)$c) ?></span><?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </div>

    <?php elseif ($variant === 'trio'): ?>
      <div class="fig-trio">
        <?php foreach (($fig['cards'] ?? []) as $c): ?>
        <div class="mini-card tone-<?= h((string)($c['tone'] ?? 'beige')) ?>">
          <p class="mc-no"><?= h((string)($c['no'] ?? '')) ?></p>
          <h4><?= h((string)($c['title'] ?? '')) ?></h4>
          <p><?= h((string)($c['desc'] ?? '')) ?></p>
        </div>
        <?php endforeach; ?>
      </div>

    <?php elseif ($variant === 'stack'): ?>
      <div class="fig-stack">
        <?php foreach (($fig['items'] ?? []) as $it): ?>
        <div class="stack-card tone-<?= h((string)($it['tone'] ?? 'beige')) ?>">
          <h4><span class="sc-no"><?= h((string)($it['no'] ?? '')) ?></span> <?= h((string)($it['title'] ?? '')) ?></h4>
          <?php foreach (($it['paragraphs'] ?? []) as $p): ?><p><?= h((string)$p) ?></p><?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </div>

    <?php elseif ($variant === 'bullets'): ?>
      <?php if ($title !== ''): ?><h3 class="fig-title left"><?= h($title) ?></h3><?php endif; ?>
      <ul class="fig-bullets">
        <?php foreach (($fig['items'] ?? []) as $it): ?><li><?= h((string)$it) ?></li><?php endforeach; ?>
      </ul>
      <?php if (!empty($fig['strong'])): ?><p class="fig-strong"><?= h((string)$fig['strong']) ?></p><?php endif; ?>

    <?php else: ?>
      <?php if ($title !== ''): ?><h3 class="fig-title left"><?= h($title) ?></h3><?php endif; ?>
      <p class="fig-text left"><?= h((string)($fig['text'] ?? '')) ?></p>
    <?php endif; ?>
  </div>

  <?php if ($note !== ''): ?><p class="fig-note"><?= h($note) ?></p><?php endif; ?>
</div>
