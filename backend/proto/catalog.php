<?php
// 原型站目录索引与图文卡片采集（含创建时间 created、封面、分类、搜索与分页）

function proto_type_label(string $type): string {
    static $map = [
        'interactive' => '互动应用',
        'hub'         => '专题合集',
        'explainer'   => '深度解读',
        'repost'      => '精选转载',
        'archive'     => '归档文库',
    ];
    return $map[$type] ?? ($type !== '' ? $type : '原型站');
}

function proto_normalize_category(array $site, string $kicker): string {
    $explicit = trim((string)($site['hub']['category'] ?? ''));
    if ($explicit !== '' && $explicit !== '原清单标记：不相关') {
        return $explicit;
    }

    $type = (string)($site['type'] ?? '');
    $text = $kicker . ' ' . (string)($site['title'] ?? '');

    if ($type === 'hub' || mb_stripos($text, '导航') !== false || mb_stripos($text, '合集') !== false) {
        if ($type === 'interactive' || mb_stripos($text, '游戏') !== false) return '互动与体验';
        return '导航合集';
    }
    if ($type === 'interactive' || mb_stripos($text, '小游戏') !== false || mb_stripos($text, '陪伴') !== false) {
        return '互动与体验';
    }
    if (mb_stripos($text, '闲鱼') !== false) {
        return '闲鱼电商';
    }
    if (mb_stripos($text, '提示词') !== false || mb_stripos($text, 'Agent') !== false || mb_stripos($text, '工作流') !== false || mb_stripos($text, 'Codex') !== false || mb_stripos($text, 'Skill') !== false) {
        return '提示词与Agent';
    }
    if (mb_stripos($text, 'AI工具') !== false || mb_stripos($text, '实测') !== false || mb_stripos($text, '视频') !== false || mb_stripos($text, '即梦') !== false || mb_stripos($text, '可灵') !== false) {
        return 'AI工具实测';
    }
    if (mb_stripos($text, '变现') !== false || mb_stripos($text, '起号') !== false || mb_stripos($text, '带货') !== false || mb_stripos($text, '定价') !== false || mb_stripos($text, '虚拟产品') !== false) {
        return 'AI变现与起号';
    }
    if (mb_stripos($text, '认知') !== false || mb_stripos($text, '方法论') !== false || mb_stripos($text, '道家') !== false || mb_stripos($text, '孙子') !== false || mb_stripos($text, '博弈') !== false || mb_stripos($text, '成长') !== false || mb_stripos($text, '生存') !== false) {
        return '认知方法论';
    }
    if (mb_stripos($text, '案例') !== false || mb_stripos($text, '拆解') !== false || mb_stripos($text, '复盘') !== false) {
        return '案例拆解';
    }
    return '精选专题';
}

function proto_resolve_cover(array $site, array $hero): string {
    $dir = (string)($site['dir'] ?? '');
    if ($dir === '') return '';

    $cv = trim((string)($hero['cover'] ?? ''));
    if ($cv !== '' && !preg_match('~^https?://~i', $cv)) {
        $rel = ltrim($cv, '/');
        if (is_file("$dir/assets/$rel")) {
            return proto_url($site, 'assets/' . $rel);
        }
    }

    foreach (['img/cover.svg', 'img/infographic.svg', 'img/cover.png', 'img/cover.jpg', 'img/cover.webp'] as $fallback) {
        if (is_file("$dir/assets/$fallback")) {
            return proto_url($site, 'assets/' . $fallback);
        }
    }

    $imgs = glob("$dir/assets/img/*.{svg,png,jpg,jpeg,webp}", GLOB_BRACE) ?: [];
    if (!empty($imgs)) {
        return proto_url($site, 'assets/img/' . basename($imgs[0]));
    }
    return '';
}

/**
 * 解析站点创建时间（YYYY-MM-DD）：
 *   1. site.json 显式声明 created
 *   2. CHANGES.md 中最早的一条版本日期
 *   3. data/source.json 中的 fetched 日期
 *   4. site.json 文件时间戳 / updated 兜底
 */
function proto_resolve_created(array $site, array $src): string {
    $explicit = trim((string)($site['created'] ?? ''));
    if ($explicit !== '') return $explicit;

    $dir = (string)($site['dir'] ?? '');
    if ($dir !== '' && is_file("$dir/CHANGES.md")) {
        $md = (string)@file_get_contents("$dir/CHANGES.md");
        if (preg_match_all('/^##\s+v?[^\n]*?(\d{4}-\d{2}-\d{2})/m', $md, $m) && !empty($m[1])) {
            $dates = $m[1];
            sort($dates);
            return $dates[0];
        }
    }

    $fetched = trim((string)($src['fetched'] ?? ''));
    if (preg_match('/(\d{4}-\d{2}-\d{2})/', $fetched, $m)) {
        return $m[1];
    }

    $siteFile = $dir !== '' ? "$dir/site.json" : '';
    if ($siteFile !== '' && is_file($siteFile)) {
        $ts = @filectime($siteFile) ?: @filemtime($siteFile);
        if ($ts) return date('Y-m-d', $ts);
    }

    return (string)($site['updated'] ?? '');
}

function proto_catalog_all(): array {
    $items = [];
    foreach (proto_site_list() as $s) {
        $dir = (string)($s['dir'] ?? '');
        $hero = [];
        $cf = "$dir/data/content.json";
        if (is_file($cf)) {
            $content = json_decode((string)file_get_contents($cf), true);
            if (is_array($content) && isset($content['hero']) && is_array($content['hero'])) {
                $hero = $content['hero'];
            }
        }

        $src = [];
        $sf = "$dir/data/source.json";
        if (is_file($sf)) {
            $parsed = json_decode((string)file_get_contents($sf), true);
            if (is_array($parsed)) $src = $parsed;
        }

        $kicker = trim((string)($hero['kicker'] ?? ''));
        $type = trim((string)($s['type'] ?? ''));
        $authorHandle = trim((string)($src['author']['handle'] ?? ($src['user'] ?? '')));
        $authorName = trim((string)($src['author']['name'] ?? ''));
        $author = $authorName !== '' ? $authorName : ($authorHandle !== '' ? '@' . ltrim($authorHandle, '@') : '');
        $sourceUrl = (string)($src['url'] ?? ($s['source']['url'] ?? ''));
        $created = proto_resolve_created($s, $src);
        $updated = (string)($s['updated'] ?? $created);

        $items[] = [
            'id' => (string)$s['id'],
            'title' => (string)($s['title'] ?? $s['id']),
            'desc' => (string)($s['desc'] ?? ($hero['subtitle'] ?? '')),
            'type' => $type,
            'type_label' => proto_type_label($type),
            'category' => proto_normalize_category($s, $kicker),
            'kicker' => $kicker,
            'cover' => proto_resolve_cover($s, $hero),
            'author' => $author,
            'author_handle' => $authorHandle !== '' ? '@' . ltrim($authorHandle, '@') : '',
            'has_source' => $sourceUrl !== '',
            'version' => (string)($s['version'] ?? '0.1.0'),
            'created' => $created,
            'updated' => $updated,
            'url' => proto_url($s),
        ];
    }
    return $items;
}

function proto_catalog_query(array $params): array {
    $all = proto_catalog_all();
    $totalAll = count($all);

    $catCounts = [];
    $typeCounts = [];
    $latestUpdated = '';
    foreach ($all as $it) {
        $catCounts[$it['category']] = ($catCounts[$it['category']] ?? 0) + 1;
        if ($it['type'] !== '') {
            $typeCounts[$it['type']] = ($typeCounts[$it['type']] ?? 0) + 1;
        }
        if ($it['updated'] > $latestUpdated) {
            $latestUpdated = $it['updated'];
        }
    }
    arsort($catCounts);
    $categories = [];
    foreach ($catCounts as $name => $count) {
        $categories[] = ['name' => $name, 'count' => $count];
    }
    arsort($typeCounts);
    $types = [];
    foreach ($typeCounts as $key => $count) {
        $types[] = ['key' => $key, 'label' => proto_type_label($key), 'count' => $count];
    }

    $q = trim((string)($params['q'] ?? ''));
    $category = trim((string)($params['category'] ?? ''));
    $type = trim((string)($params['type'] ?? ''));
    $sort = trim((string)($params['sort'] ?? 'created'));

    $filtered = array_values(array_filter($all, static function (array $it) use ($q, $category, $type): bool {
        if ($category !== '' && $category !== 'all' && $it['category'] !== $category) {
            return false;
        }
        if ($type !== '' && $type !== 'all' && $it['type'] !== $type) {
            return false;
        }
        if ($q !== '') {
            $haystack = mb_strtolower(implode(' ', [
                $it['id'],
                $it['title'],
                $it['desc'],
                $it['category'],
                $it['kicker'],
                $it['type_label'],
                $it['author'],
                $it['author_handle'],
                $it['created'],
            ]));
            $tokens = preg_split('/\s+/u', mb_strtolower($q), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($tokens as $tok) {
                if (mb_strpos($haystack, $tok) === false) return false;
            }
        }
        return true;
    }));

    if ($sort === 'title') {
        usort($filtered, static fn($a, $b) => strcmp($a['title'], $b['title']));
    } elseif ($sort === 'version') {
        usort($filtered, static fn($a, $b) => version_compare($b['version'], $a['version']) ?: strcmp($b['updated'], $a['updated']));
    } elseif ($sort === 'updated') {
        usort($filtered, static fn($a, $b) => strcmp($b['updated'] . ' ' . $b['created'], $a['updated'] . ' ' . $a['created']) ?: strcmp($a['id'], $b['id']));
    } else {
        // 默认按创建时间降序，同日按更新时间降序
        usort($filtered, static fn($a, $b) => strcmp($b['created'] . ' ' . $b['updated'], $a['created'] . ' ' . $a['updated']) ?: strcmp($a['id'], $b['id']));
    }

    $total = count($filtered);
    $offset = max(0, (int)($params['offset'] ?? 0));
    $hasLimit = isset($params['limit']) && $params['limit'] !== '';
    $limit = $hasLimit ? max(1, min(100, (int)$params['limit'])) : $total;

    $slice = $hasLimit ? array_slice($filtered, $offset, $limit) : $filtered;
    $nextOffset = $offset + count($slice);
    $hasMore = $hasLimit && ($nextOffset < $total);

    return [
        'ok' => true,
        'sites' => $slice,
        'total' => $total,
        'total_all' => $totalAll,
        'offset' => $offset,
        'limit' => $limit,
        'has_more' => $hasMore,
        'next_offset' => $nextOffset,
        'latest_updated' => $latestUpdated,
        'categories' => $categories,
        'types' => $types,
    ];
}
