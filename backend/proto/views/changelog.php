<?php
/**
 * 框架默认视图：迭代记录时间线 + 「记录一次优化」表单
 * 站点包放一个同名 views/changelog.php 即可覆盖；样式在 changelog.css，颜色取站点 layout 的主题变量
 *
 * @var array $site
 */
proto_title('迭代记录');
$entries = proto_changes($site);
$version = (string)($site['version'] ?? '0.1.0');
$latest = $entries[0] ?? null;
?>
<div class="pc">
  <header class="pc-head">
    <p class="pc-kicker">迭代记录</p>
    <h1 class="pc-title"><?= h((string)($site['title'] ?? '')) ?></h1>
    <p class="pc-meta">
      当前版本 <b>v<?= h($version) ?></b>
      <?php if ($latest): ?> · 最近更新 <?= h($latest['date']) ?>：<?= h($latest['title']) ?><?php endif; ?>
    </p>
    <a class="pc-back" href="<?= proto_url($site) ?>">← 返回站点</a>
  </header>

  <?php if (!$entries): ?>
    <p class="pc-empty">还没有记录，用下面的表单写下第一条。</p>
  <?php else: ?>
    <ol class="pc-timeline">
      <?php foreach ($entries as $e): ?>
      <li class="pc-entry">
        <div class="pc-entry-head">
          <span class="pc-version">v<?= h($e['version'] !== '' ? $e['version'] : '?') ?></span>
          <span class="pc-date"><?= h($e['date']) ?></span>
        </div>
        <h2 class="pc-entry-title"><?= h($e['title']) ?></h2>
        <?php foreach ($e['sections'] as $s): ?>
          <div class="pc-sec">
            <?php if ($s['title'] !== ''): ?><h3><?= h($s['title']) ?></h3><?php endif; ?>
            <?php if ($s['text']): ?><p><?= implode('<br>', array_map('proto_inline', $s['text'])) ?></p><?php endif; ?>
            <?php if ($s['items']): ?>
            <ul><?php foreach ($s['items'] as $item): ?><li><?= proto_inline($item) ?></li><?php endforeach; ?></ul>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>

  <form class="pc-form" data-changes-form data-changes-url="<?= proto_url($site, 'api/changes') ?>">
    <h2>记录一次优化</h2>
    <p class="pc-hint">提交后写进站点包的 CHANGES.md（新条目在最上面），并同步 site.json 的版本号和更新日期。</p>
    <label>标题<input name="title" required maxlength="120" placeholder="例如：对比图改成拖动分割线"></label>
    <label>版本号（留空自动递增）<input name="version" placeholder="<?= h(proto_version_bump($version)) ?>" pattern="\d+(\.\d+){0,3}"></label>
    <label>改了什么<textarea name="what" rows="3" placeholder="每行一条"></textarea></label>
    <label>为什么<textarea name="why" rows="2" placeholder="遇到了什么问题，想解决什么"></textarea></label>
    <label>下一步<textarea name="next" rows="2" placeholder="每行一条"></textarea></label>
    <div class="pc-actions">
      <button type="submit">写入迭代记录</button>
      <span class="pc-msg" data-changes-msg></span>
    </div>
  </form>
</div>
