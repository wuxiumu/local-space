<?php
/**
 * 合集公共采集器（只定义函数，不输出内容；被 home.php 与 blocks/sitesgrid.php 共用）
 * 约定：站点 data/source.json 或 site.json.source 的 url 指向 x.com/twitter.com 即视为 X 站，自动收录
 */
if (!function_exists('hub_collect_x_sites')) {
/** 扫描各站点包的自我介绍数据，返回按分类分组的 X 站卡片 */
function hub_collect_x_sites(): array
{
    static $known = ['AI变现与起号', '提示词与Agent工作流', '案例拆解', 'AI工具实测', '认知方法论', '闲鱼电商', '原清单标记：不相关'];
    static $kinds = ['x_article' => 'X 长文', 'x_note_tweet' => '长推文', 'x_tweet' => '推文', 'x-article' => 'X 长文', 'x-article-2' => 'X 长文'];
    $groups = [];
    $misc = [];
    $seen = [];
    foreach (proto_site_list() as $s) {
        $dir = (string)($s['dir'] ?? '');
        $src = [];
        $sf = "$dir/data/source.json";
        if ($sf !== '' && is_file($sf)) $src = json_decode((string)file_get_contents($sf), true) ?: [];
        $url = strtolower((string)($src['url'] ?? (($s['source'] ?? [])['url'] ?? '')));
        if (!preg_match('~(?:x|twitter)\.com/~', $url)) continue;
        if (in_array($s['id'], $seen, true)) continue;
        $seen[] = $s['id'];
        $hero = [];
        $cf = "$dir/data/content.json";
        if (is_file($cf)) $hero = (json_decode((string)file_get_contents($cf), true) ?: [])['hero'] ?? [];
        $cover = '';
        $cv = (string)($hero['cover'] ?? '');
        if ($cv !== '' && !preg_match('~^https?://~', $cv) && is_file("$dir/assets/$cv")) {
            $cover = proto_res($s, $cv);
        } elseif (is_file("$dir/assets/img/infographic.svg")) {
            $cover = proto_res($s, 'img/infographic.svg');   // 生成器兜底：无 hero.cover 时用信息图
        }
        $card = [
            'id'      => (string)$s['id'],
            'title'   => (string)($s['title'] ?: $s['id']),
            'desc'    => (string)($s['desc'] ?: ($hero['subtitle'] ?? '')),
            'cover'   => $cover,
            'badge'   => $kinds[(string)($src['kind'] ?? '')] ?? 'X 内容',
            'author'  => (string)($src['author']['handle'] ?? ($src['user'] ?? '')),
            'version' => (string)($s['version'] ?? '0.1.0'),
            'updated' => (string)($s['updated'] ?? ''),
            'kicker'  => (string)($hero['kicker'] ?? ''),
        ];
        $cat = (string)($s['hub']['category'] ?? $card['kicker']);
        if (in_array($cat, $known, true)) $groups[$cat][] = $card; else $misc[] = $card;
    }
    foreach ($groups as &$g) usort($g, fn($a, $b) => strcmp($b['updated'] . $b['id'], $a['updated'] . $a['id']));
    usort($misc, fn($a, $b) => strcmp($b['updated'] . $b['id'], $a['updated'] . $a['id']));
    $out = [];
    foreach ($known as $cat) if (!empty($groups[$cat])) $out[] = ['title' => $cat, 'items' => $groups[$cat]];
    if ($misc) $out[] = ['title' => '更多 X 站', 'items' => $misc];
    return $out;
}

/** 实时 X 站总数 */
function hub_x_count(): int
{
    $n = 0;
    foreach (hub_collect_x_sites() as $g) $n += count($g['items']);
    return $n;
}
}
