<?php
/**
 * 十五策交互速查与实战话术库：读 data/tactics.json，支持 4 维分类筛选、关键词搜索与一键复制高情商话术
 *
 * @var array $site
 * @var array $block
 */
$tactics = proto_data($site, 'tactics');
$cats = $tactics['categories'] ?? [];
$items = $tactics['items'] ?? [];
?>
<div class="tactics" data-tactics>
  <div class="tactics-bar">
    <div class="tactics-filters" role="group" aria-label="按对策类型筛选">
      <?php foreach ($cats as $i => $c): ?>
      <button type="button" class="tfilter<?= $i === 0 ? ' is-on' : '' ?>" data-tfilter="<?= h((string)$c['id']) ?>"><?= h((string)$c['label']) ?></button>
      <?php endforeach; ?>
    </div>
    <label class="tsearch">
      <span class="sr-only">搜索场景或对策关键词</span>
      <input type="search" placeholder="搜场景：如 借钱 / 加活 / 翻旧账…" data-tsearch>
    </label>
  </div>

  <div class="tgrid" data-tgrid>
    <?php foreach ($items as $it): ?>
    <article class="tcard" data-tcard data-cat="<?= h((string)$it['cat']) ?>" data-kw="<?= h((string)$it['raw'] . ' ' . $it['logic'] . ' ' . $it['script']) ?>">
      <header class="tcard-head">
        <span class="tnum"><?= h((string)$it['num']) ?></span>
        <div class="tcard-title">
          <h3><span><?= h((string)$it['trap']) ?></span><em>→ <?= h((string)$it['move']) ?></em></h3>
          <small class="tsunzi">兵法映照：<?= h((string)$it['sunzi']) ?></small>
        </div>
        <span class="tcat is-<?= h((string)$it['cat']) ?>"><?= h((string)$it['catLabel']) ?></span>
      </header>

      <p class="tlogic"><?= h((string)$it['logic']) ?></p>

      <div class="tscript">
        <div class="tscript-top">
          <span>💬 平静示范话术</span>
          <button type="button" class="tcopy" data-copy-text="<?= h((string)$it['script']) ?>">复制话术</button>
        </div>
        <blockquote><?= h((string)$it['script']) ?></blockquote>
      </div>

      <p class="tcaution"><b>慎用边界：</b><?= h((string)$it['caution']) ?></p>
    </article>
    <?php endforeach; ?>
  </div>
  <p class="tempty" data-tempty hidden>没有匹配的对策，试试换个关键词或切回「全部 15 策」。</p>
</div>
