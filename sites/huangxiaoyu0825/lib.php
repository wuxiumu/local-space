<?php
/**
 * 数据读取辅助：data/posts.jsonl + data/sync-state.json + data/profile.json
 * 站点约定：内容只在 data/（本文件在 views/ 之外，无路由），这里只负责读与规整，不产生任何输出。
 */

/** 读全部帖文（按发布时间从新到旧），附带按 id 索引 */
function hx_posts(array $site): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $file = "$site[dir]/data/posts.jsonl";
    $list = [];
    if (is_file($file)) {
        foreach (preg_split('/\r\n|\n/', (string)file_get_contents($file)) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $p = json_decode($line, true);
            if (is_array($p) && !empty($p['id'])) $list[] = $p;
        }
    }
    usort($list, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
    return $cache = $list;
}

function hx_sync_state(array $site): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $f = "$site[dir]/data/sync-state.json";
    return $cache = is_file($f) ? (array)json_decode((string)file_get_contents($f), true) : [];
}

function hx_profile(array $site): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    return $cache = proto_data($site, 'profile');
}

/** ISO UTC → Asia/Shanghai 显示串 */
function hx_time(?string $iso, bool $withTime = true): string {
    if (!$iso) return '';
    $d = new DateTimeImmutable($iso);
    $d = $d->setTimezone(new DateTimeZone('Asia/Shanghai'));
    return $d->format($withTime ? 'Y-m-d H:i' : 'Y-m-d');
}

/** 静态资源缓存版本号：取文件 mtime，改文件即换 URL，不受 max-age 缓存影响 */
function hx_ver(array $site, string $rel): string {
    $t = @filemtime("$site[dir]/assets/$rel");
    return $t ? (string)$t : '0';
}

/** 帖子摘要：截断长文本，去换行 */
function hx_excerpt(?string $text, int $len = 150): string {
    $t = trim(preg_replace('/\s+/u', ' ', (string)$text) ?? '');
    return function_exists('mb_substr') ? mb_substr($t, 0, $len) . (mb_strlen($t) > $len ? '…' : '') : substr($t, 0, $len);
}

/** 正文渲染：转义后按空行分段，链接自动加 a 标签（含 t.co 占位） */
function hx_body(?string $text): string {
    $parts = preg_split('/\n{2,}/', rtrim((string)$text)) ?: [];
    $html = '';
    foreach ($parts as $para) {
        $para = trim($para);
        if ($para === '') continue;
        $escaped = h($para);
        $escaped = preg_replace('#https?://[^\s<]+#u', '<a href="$0" target="_blank" rel="noopener">$0</a>', $escaped);
        $html .= '<p>' . nl2br($escaped) . '</p>';
    }
    return $html;
}

/** 帖文类型 → 展示名与徽章样式 */
function hx_type(?string $type): array {
    return match ($type) {
        '回复' => ['回复', 'reply'],
        '引用' => ['引用', 'quote'],
        '转帖' => ['转帖', 'repost'],
        default => ['原创', 'original'],
    };
}

/**
 * X 长文（article.plain_text）图文混排还原。
 * 抓取时图片块被拍平成「空行占位」：正文中纯空白行 = 插图位；若图片数比占位多 1，
 * 第一张按 X 文章惯例视为题图放正文最前。占位与图片数对不上则放弃（回退正文+文末图集）。
 * 返回 [html, inline_ok]；html 里的 figure 带 data-lb-index/data-href，可挂进 lightbox。
 */
function hx_body_mixed(array $site, array $p): array {
    $text = (string)($p['text'] ?? '');
    $media = [];
    foreach ((array)($p['media'] ?? []) as $x) {
        $src = !empty($x['local_file'])
            ? proto_res($site, (string)$x['local_file'])
            : (string)($x['preview_image_url'] ?: ($x['url'] ?? ''));
        if ($src !== '') $media[] = ['src' => $src, 'video' => ($x['type'] ?? '') === 'video'];
    }
    if (!$media || ($p['text_source'] ?? '') !== 'article.plain_text') return [hx_body($text), false];

    // 「仅含空白的行」= 抓取时保留的图片占位；它本身即分隔符，用 DELIM_CAPTURE 取出位置
    $parts = preg_split('/(\n[ \t]+\n)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
    $slots = (int)(count($parts) / 2);            // 奇数下标 = 占位
    $header = false;
    if ($slots === count($media)) { /* 图按占位入位 */ }
    elseif ($slots + 1 === count($media)) { $header = true; }
    else return [hx_body($text), false];

    $href = (string)($p['url'] ?? '');
    $figure = function (array $m, int $i) use ($href): string {
        return '<div class="inline-media" data-lb-index="' . $i . '" data-href="' . h($href) . '"'
            . ($m['video'] ? ' data-video="1"' : '') . '>'
            . '<img src="' . h($m['src']) . '" alt="文章插图 ' . ($i + 1) . '" loading="lazy">'
            . ($m['video'] ? '<span class="inline-play">▶</span>' : '') . '</div>';
    };
    $para = function (string $seg) use (&$html): void {
        if (trim($seg) === '') return;
        $escaped = h(trim($seg));
        $escaped = preg_replace('#https?://[^\s<]+#u', '<a href="$0" target="_blank" rel="noopener">$0</a>', $escaped);
        $html .= '<p>' . nl2br($escaped) . '</p>';
    };

    $html = '';
    $pi = 0;
    if ($header) { $html .= $figure($media[0], 0); $pi = 1; }
    foreach ($parts as $idx => $seg) {
        if ($idx % 2 === 1) {                     // 占位 → 插图
            if ($pi < count($media)) { $html .= $figure($media[$pi], $pi); $pi++; }
            continue;
        }
        // 段内再按空行细分段落（普通 \n\n 只是分段，不是图位）
        foreach (preg_split('/\n{2,}/', $seg) ?: [] as $sub) $para($sub);
    }
    for (; $pi < count($media); $pi++) $html .= $figure($media[$pi], $pi);   // 占位不够时兜底放文末
    return [$html, true];
}
