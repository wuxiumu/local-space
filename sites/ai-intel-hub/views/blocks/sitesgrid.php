<?php
/**
 * 站点合集网格（两种模式）：
 *  ① 静态：items[] {id,title,desc,cover,badge,author,version} —— 显式列卡片
 *  ② live:true —— 自动收录：扫描全部站点包，凡 data/source.json（或 site.json.source）
 *     的 url 指向 x.com / twitter.com 即入列；分组取各站 hero.kicker 的自报分类，
 *     不认识的一律进「更多 X 站」。新站只要写好自我介绍，这里不用动。
 *
 * @var array $site
 * @var array $block
 */
$live = !empty($block['live']) && empty($block['items']);
if ($live && is_file(dirname(__DIR__) . '/collect.php')) require_once dirname(__DIR__) . '/collect.php';
$groups = ($live && function_exists('hub_collect_x_sites')) ? hub_collect_x_sites() : [['title' => '', 'items' => ($block['items'] ?? [])]];

if (!function_exists('hub_render_cards')) {
function hub_render_cards(array $site, array $items): void
{
    echo '<div class="sitesgrid">';
    foreach ($items as $it) {
        if (!is_array($it) || empty($it['id'])) continue;
        printf('<a class="sitecard" href="%s">', h('/p/' . rawurlencode((string)$it['id']) . '/'));
        if (!empty($it['cover'])) {
            printf('<span class="sitecard-cover"><img src="%s" alt="" loading="lazy">', h((string)$it['cover']));
            if (!empty($it['badge'])) printf('<span class="sitecard-badge">%s</span>', h((string)$it['badge']));
            echo '</span>';
        }
        echo '<span class="sitecard-body">';
        if (empty($it['cover']) && !empty($it['badge'])) printf('<span class="sitecard-badge is-inline">%s</span>', h((string)$it['badge']));
        printf('<b>%s</b>', h((string)($it['title'] ?? $it['id'])));
        if (!empty($it['desc'])) printf('<span>%s</span>', h((string)$it['desc']));
        $meta = [];
        if (!empty($it['author'])) $meta[] = '@' . $it['author'];
        if (!empty($it['kicker']) && empty($it['live_off'])) $meta[] = $it['kicker'];
        $meta[] = 'v' . ($it['version'] ?? '0.1.0');
        printf('<small>%s →</small>', h(implode(' · ', array_slice($meta, 0, 3))));
        echo '</span></a>';
    }
    echo '</div>';
}
}
?>
<?php if (!$live && !empty($groups[0]['items'])): ?>
  <?php hub_render_cards($site, $groups[0]['items']); ?>
<?php else: ?>
  <p class="hub-stats">自动收录 <b><?= count(array_merge(...array_map(fn($g) => $g['items'], $groups ?: [['items' => []]]))) ?></b> 个 X 站 · 分组取自各站自报分类 · 更新于 <?= h(date('Y-m-d H:i')) ?></p>
  <?php foreach ($groups as $gi => $g): ?>
  <div class="sgrid-group">
    <h3 class="sgrid-head"><span><?= h((string)$g['title']) ?></span><em><?= count($g['items']) ?> 站</em></h3>
    <?php hub_render_cards($site, $g['items']); ?>
  </div>
  <?php endforeach; ?>
  <?php if (!$groups): ?><p class="hub-stats">还没有收录到任何 X 站。</p><?php endif; ?>
<?php endif; ?>
