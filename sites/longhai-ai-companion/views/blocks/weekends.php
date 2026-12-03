<?php
/**
 * 交互式「516 个亲子周末点阵图」：拖动孩子年龄，直观感受已用与剩余的高质量陪伴周末。
 *
 * @var array $site
 * @var array $block
 */
$defaultAge = (float)($block['default_age'] ?? 5);
?>
<div class="weekends" data-weekends data-default-age="<?= h((string)$defaultAge) ?>">
  <div class="wk-controls">
    <label class="wk-label" for="wk-age-range">
      <span>孩子当前年龄</span>
      <strong data-wk-age-text><?= h((string)$defaultAge) ?> 岁</strong>
    </label>
    <input id="wk-age-range" class="wk-range" type="range" min="0" max="18" step="0.5" value="<?= h((string)$defaultAge) ?>" data-wk-range aria-label="调整孩子当前年龄">
    <div class="wk-presets" role="group" aria-label="快捷年龄">
      <button type="button" class="wk-pill" data-wk-set="1">1 岁</button>
      <button type="button" class="wk-pill" data-wk-set="3">3 岁</button>
      <button type="button" class="wk-pill is-on" data-wk-set="5">5 岁（原文七七）</button>
      <button type="button" class="wk-pill" data-wk-set="9">9 岁</button>
      <button type="button" class="wk-pill" data-wk-set="12">12 岁（初一）</button>
    </div>
  </div>

  <div class="wk-stats" aria-live="polite">
    <div class="wk-stat">
      <small>已经一起度过</small>
      <b data-wk-used>244</b>
      <span>个周末（<em data-wk-pct>47%</em>）</span>
    </div>
    <div class="wk-stat is-accent">
      <small>18 岁前大约还剩</small>
      <b data-wk-left>272</b>
      <span>个珍贵周末</span>
    </div>
    <div class="wk-stat is-cool">
      <small>其中初高中合计仅剩</small>
      <b data-wk-teen>48</b>
      <span>个周末（初中 36 + 高中 12）</span>
    </div>
  </div>

  <div class="wk-grid" data-wk-grid aria-label="516 个亲子周末点阵图"></div>

  <div class="wk-legend">
    <span><i class="dot is-used"></i>已走过的周末</span>
    <span><i class="dot is-pre"></i>0–5 岁学龄前（244）</span>
    <span><i class="dot is-bridge"></i>5–6 岁幼小衔接（44）</span>
    <span><i class="dot is-elem"></i>小学 6 年（180）</span>
    <span><i class="dot is-mid"></i>初中 3 年（36）</span>
    <span><i class="dot is-high"></i>高中 3 年（12）</span>
  </div>

  <p class="wk-note">
    <strong>本站复核注：</strong>原文测算 0–18 岁共 516 个亲子周末，0–5 岁已用 244 个（约 47%），剩余 272 个（含 5–6 岁学前过渡约 44 周 + 小学 180 周 + 初中 36 周 + 高中 12 周）。每个圆点代表一个周末，真正稀缺的不是工具，而是把注意力 100% 留给孩子的这段不可逆时光。
  </p>

  <div class="wk-cta">
    <span>想把这周末变成「注意力聚焦 + 双向互动」的快乐时光？</span>
    <a class="btn btn-primary btn-sm" href="/p/companion-games/">打开陪伴系列 HTML 小游戏 →</a>
  </div>
</div>
