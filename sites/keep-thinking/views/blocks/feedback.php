<?php
/**
 * 反馈：点赞（api/like）+ 留言（api/feedback），列表只展示最新 5 条
 *
 * @var array $site
 * @var array $block
 */
?>
<div class="feedback" data-feedback data-like-url="<?= proto_url($site, 'api/like') ?>" data-feedback-url="<?= proto_url($site, 'api/feedback') ?>">
  <div class="feedback-like">
    <button type="button" class="like" data-like><span class="like-icon" aria-hidden="true">♥</span> 有用 <b data-like-count>–</b></button>
    <span class="feedback-hint">点赞数存在站点包的 <code>state/like.json</code>，每台设备只能点一次</span>
  </div>
  <form class="feedback-form" data-feedback-form>
    <textarea name="text" rows="2" maxlength="300" placeholder="补充一句：哪里没讲清、还想看什么？" required></textarea>
    <div class="feedback-actions">
      <button class="btn btn-primary btn-sm" type="submit">留言</button>
      <span class="feedback-msg" data-feedback-msg></span>
    </div>
  </form>
  <ul class="feedback-list" data-feedback-list></ul>
</div>
