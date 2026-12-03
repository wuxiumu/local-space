<?php
/**
 * 影院级视频播放块：独立占宽 + 海报模糊环境光（无黑边）+ 大号播放按钮 + 底部大控制条 + 影院放大弹窗
 * 字段：video, poster, ratio ('portrait'|'square'|'landscape'), duration, spec, title, caption
 *
 * @var array $site
 * @var array $block
 */
$videoRef = (string)($block['video'] ?? '');
if ($videoRef === '') return;
$videoUrl = proto_res($site, $videoRef);
$posterUrl = !empty($block['poster']) ? proto_res($site, (string)$block['poster']) : '';
$ratio = (string)($block['ratio'] ?? 'landscape');
$duration = (string)($block['duration'] ?? '');
$spec = (string)($block['spec'] ?? '');
$caption = (string)($block['caption'] ?? '');
$vidId = 'vid-' . preg_replace('/[^a-z0-9_-]/i', '', (string)($block['id'] ?? 'x'));
?>
<div class="vcard" data-video-card data-ratio="<?= h($ratio) ?>" id="<?= h($vidId) ?>">
  <div class="vcard-stage is-<?= h($ratio) ?>" data-v-stage>
    <?php if ($posterUrl !== ''): ?>
    <div class="vcard-ambient" aria-hidden="true">
      <img src="<?= h($posterUrl) ?>" alt="">
    </div>
    <?php endif; ?>

    <div class="vcard-frame">
      <video playsinline preload="metadata" data-v-el<?php if ($posterUrl !== ''): ?> poster="<?= h($posterUrl) ?>"<?php endif; ?>>
        <source src="<?= h($videoUrl) ?>" type="video/mp4">
        你的浏览器暂不支持播放 MP4 视频。
      </video>

      <button type="button" class="vcard-play-overlay" data-v-overlay aria-label="播放视频">
        <span class="vcard-play-circle" aria-hidden="true">▶</span>
        <span class="vcard-play-hint">点击播放原片</span>
      </button>

      <div class="vcard-badges" aria-hidden="true">
        <?php if ($spec !== ''): ?><span class="vcard-badge"><?= h($spec) ?></span><?php endif; ?>
        <?php if ($duration !== ''): ?><span class="vcard-badge is-dur"><?= h($duration) ?></span><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="vcard-dock" role="group" aria-label="视频播放控制">
    <div class="vcard-scrub">
      <button type="button" class="vctl vctl-main" data-v-toggle aria-label="播放或暂停">▶ 播放</button>
      <span class="vcard-time" data-v-time>0:00 / <?= h($duration ?: '0:00') ?></span>
      <input type="range" class="vcard-range" min="0" max="1000" value="0" step="1" data-v-range aria-label="播放进度">
    </div>
    <div class="vcard-tools">
      <button type="button" class="vctl" data-v-mute aria-label="静音切换">🔊 有声</button>
      <button type="button" class="vctl" data-v-speed aria-label="切换倍速">1× 正常</button>
      <button type="button" class="vctl" data-v-loop aria-label="循环播放">🔁 单次</button>
      <button type="button" class="vctl vctl-accent" data-v-theater aria-label="影院放大播放">⛶ 放大看</button>
      <a class="vctl" href="<?= h($videoUrl) ?>" download>⬇ 下载</a>
    </div>
  </div>

  <?php if ($caption !== ''): ?>
  <p class="vcard-caption"><?= h($caption) ?></p>
  <?php endif; ?>

  <dialog class="vmodal" data-v-modal aria-label="影院模式视频播放">
    <div class="vmodal-box">
      <div class="vmodal-head">
        <strong><?= h((string)($block['title'] ?? '原片播放')) ?></strong>
        <button type="button" class="vmodal-close" data-v-close aria-label="关闭影院播放">✕ 关闭</button>
      </div>
      <div class="vmodal-body is-<?= h($ratio) ?>">
        <video controls playsinline preload="metadata" data-v-modal-el<?php if ($posterUrl !== ''): ?> poster="<?= h($posterUrl) ?>"<?php endif; ?>>
          <source src="<?= h($videoUrl) ?>" type="video/mp4">
        </video>
      </div>
      <?php if ($caption !== ''): ?><p class="vmodal-cap"><?= h($caption) ?></p><?php endif; ?>
    </div>
  </dialog>
</div>
