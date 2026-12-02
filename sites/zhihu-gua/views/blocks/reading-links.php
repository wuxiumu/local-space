<?php
/**
 * 关联阅读列表。groups[] 接受可选 title、intro 和 links[] {label, view, query?}。
 *
 * @var array $site
 * @var array $block
 */
?>
<div class="reading-groups">
  <?php foreach (($block['groups'] ?? []) as $group): ?>
  <div class="reading-group">
    <?php if (!empty($group['title'])): ?><h3><?= h($group['title']) ?></h3><?php endif; ?>
    <?php if (!empty($group['intro'])): ?><p><?= h($group['intro']) ?></p><?php endif; ?>
    <ul class="reading-links">
      <?php foreach ($group['links'] as $link):
        $href = proto_url($site, $link['view']);
        if (!empty($link['query'])) $href .= '?' . http_build_query($link['query']);
      ?>
      <li><a href="<?= h($href) ?>"><?= h($link['label']) ?></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endforeach; ?>
</div>
