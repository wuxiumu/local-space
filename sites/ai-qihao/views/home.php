<?php
/**
 * 首页：Hero（航线图开场）+ 平台背景卡 + 分工两栏 + 7 步路线（内嵌可复制提示词）
 *       + 5 条禁区 + 声明入口表，尾部块走框架标准 blocks（checklist / source / feedback）
 *
 * @var array $site
 */
$data = proto_data($site, 'content');
proto_title('AI 时代起号全攻略 · 7 步路线（附提示词）');
$hero = $data['hero'] ?? [];
$crackdown = $data['crackdown'] ?? [];
$split = $data['split'] ?? [];
$steps = $data['steps'] ?? [];
$steps_intro = $data['stepsIntro'] ?? [];
$redlines = $data['redlines'] ?? [];
$disclose = $data['disclose'] ?? [];
?>
<header class="hero full-bleed" id="home">
  <div class="hero-inner">
    <?php if (!empty($hero['kicker'])): ?><p class="hero-kicker"><?= h((string)$hero['kicker']) ?></p><?php endif; ?>
    <h1 class="hero-title"><?= h((string)($hero['title'] ?? $site['title'])) ?></h1>
    <?php if (!empty($hero['subtitle'])): ?><p class="hero-sub"><?= h((string)$hero['subtitle']) ?></p><?php endif; ?>
    <?php if (!empty($hero['chips'])): ?>
    <ul class="hero-chips">
      <?php foreach ($hero['chips'] as $chip): ?><li><?= h((string)$chip) ?></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php foreach (($hero['lede'] ?? []) as $p): ?><p class="hero-lede"><?= proto_inline((string)$p) ?></p><?php endforeach; ?>
    <?php if (!empty($hero['actions'])): ?>
    <div class="hero-actions">
      <?php foreach ($hero['actions'] as $act):
        $href = (string)($act['href'] ?? '');
        if ($href === '') continue;
        $isAnchor = str_starts_with($href, '#');
      ?>
      <a class="btn <?= $isAnchor ? 'btn-ghost' : 'btn-primary' ?>" href="<?= h($href) ?>"<?= !empty($act['external']) ? ' target="_blank" rel="noopener"' : '' ?>><?= h((string)($act['label'] ?? '')) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</header>

<section class="band full-bleed" id="bg">
  <div class="band-inner">
    <header class="sec-head">
      <?php if (!empty($crackdown['kicker'])): ?><p class="kicker"><?= h((string)$crackdown['kicker']) ?></p><?php endif; ?>
      <h2><?= h((string)($crackdown['title'] ?? '')) ?></h2>
      <?php if (!empty($crackdown['intro'])): ?><p class="sub"><?= h((string)$crackdown['intro']) ?></p><?php endif; ?>
    </header>
    <div class="law-grid">
      <?php foreach (($crackdown['cards'] ?? []) as $card): ?>
      <article class="law-card">
        <h3><span class="law-name"><?= h((string)($card['platform'] ?? '')) ?></span><span class="law-when"><?= h((string)($card['when'] ?? '')) ?></span></h3>
        <ul>
          <?php foreach (($card['points'] ?? []) as $pt): ?><li><?= proto_inline((string)$pt) ?></li><?php endforeach; ?>
        </ul>
      </article>
      <?php endforeach; ?>
    </div>
    <?php if (!empty($crackdown['verdict'])): ?>
    <p class="verdict"><?= proto_inline((string)$crackdown['verdict']) ?></p>
    <?php endif; ?>

    <?php if (!empty($split['title'])): ?>
    <div class="split" id="split">
      <h3 class="split-title"><?= h((string)$split['title']) ?></h3>
      <div class="split-cols">
        <?php foreach (['left' => 'ai', 'right' => 'you'] as $k => $cls): $col = $split[$k] ?? []; ?>
        <div class="split-col split-<?= $cls ?>">
          <p class="split-label"><?= h((string)($col['label'] ?? '')) ?><span><?= h((string)($col['note'] ?? '')) ?></span></p>
          <ul>
            <?php foreach (($col['items'] ?? []) as $it): ?><li><?= proto_inline((string)$it) ?></li><?php endforeach; ?>
          </ul>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($split['foot'])): ?><p class="split-foot"><?= h((string)$split['foot']) ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<section class="band band-steps full-bleed" id="steps">
  <div class="band-inner">
    <header class="sec-head">
      <?php if (!empty($steps_intro['kicker'])): ?><p class="kicker"><?= h((string)$steps_intro['kicker']) ?></p><?php endif; ?>
      <h2><?= h((string)($steps_intro['title'] ?? '')) ?></h2>
      <?php if (!empty($steps_intro['sub'])): ?><p class="sub"><?= h((string)$steps_intro['sub']) ?></p><?php endif; ?>
    </header>
    <ol class="step-rail">
      <?php foreach ($steps as $st): ?>
      <li><a href="#<?= h((string)($st['id'] ?? '')) ?>" data-rail-target="<?= h((string)($st['id'] ?? '')) ?>"><span><?= h((string)($st['num'] ?? '')) ?></span><?= h((string)($st['tag'] ?? '')) ?></a></li>
      <?php endforeach; ?>
    </ol>

    <?php foreach ($steps as $st): ?>
    <article class="step<?= !empty($st['key']) ? ' is-key' : '' ?>" id="<?= h((string)($st['id'] ?? '')) ?>">
      <div class="step-head">
        <span class="step-num" aria-hidden="true"><?= h((string)($st['num'] ?? '')) ?></span>
        <div>
          <h3><?= h((string)($st['title'] ?? '')) ?>
            <?php if (!empty($st['key'])): ?><em class="step-key-badge">关键一步</em><?php endif; ?>
          </h3>
          <?php foreach (($st['why'] ?? []) as $w): ?><p class="step-why"><?= proto_inline((string)$w) ?></p><?php endforeach; ?>
        </div>
      </div>
      <?php if (!empty($st['prompt'])): $pid = (string)($st['id'] ?? 'step') . '-prompt'; ?>
      <div class="prompt">
        <div class="prompt-bar">
          <span class="prompt-stat">提示词 · 第 <?= h((string)($st['num'] ?? '')) ?> 步 · <?= number_format(mb_strlen(preg_replace('/\s/u', '', (string)$st['prompt']))) ?> 字</span>
          <button class="btn btn-primary btn-sm" type="button" data-copy="#<?= h($pid) ?>">复制提示词</button>
        </div>
        <pre class="prompt-body" id="<?= h($pid) ?>"><?= h((string)$st['prompt']) ?></pre>
      </div>
      <?php endif; ?>
      <?php if (!empty($st['note'])): ?>
      <p class="step-note"><b>别忘了</b><?= h((string)$st['note']) ?></p>
      <?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="band band-danger full-bleed" id="redlines">
  <div class="band-inner">
    <header class="sec-head">
      <?php if (!empty($redlines['kicker'])): ?><p class="kicker"><?= h((string)$redlines['kicker']) ?></p><?php endif; ?>
      <h2><?= h((string)($redlines['title'] ?? '')) ?></h2>
      <?php if (!empty($redlines['intro'])): ?><p class="sub"><?= h((string)$redlines['intro']) ?></p><?php endif; ?>
    </header>
    <div class="red-grid">
      <?php foreach (($redlines['items'] ?? []) as $i => $red): ?>
      <article class="red-card">
        <span class="red-x" aria-hidden="true"><?= $i + 1 ?></span>
        <h3><?= h((string)($red['title'] ?? '')) ?></h3>
        <p><?= proto_inline((string)($red['desc'] ?? '')) ?></p>
      </article>
      <?php endforeach; ?>
    </div>

    <?php if (!empty($disclose['rows'])): ?>
    <div class="disclose" id="disclose">
      <h3><?= h((string)($disclose['title'] ?? '')) ?></h3>
      <table>
        <tbody>
          <?php foreach ($disclose['rows'] as $row): ?>
          <tr><th><?= h((string)($row['platform'] ?? '')) ?></th><td><?= h((string)($row['path'] ?? '')) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php if (!empty($disclose['note'])): ?><p class="disclose-note"><?= h((string)$disclose['note']) ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php foreach (($data['blocks'] ?? []) as $block) proto_block($site, $block); ?>
