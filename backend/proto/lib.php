<?php
// 原型站框架内核：站点包加载 / 数据读取 / 渲染 / 接口执行 / 状态存储 / 迭代记录
// 一个站点 = sites/<id>/ 一个目录包；路由见 dispatch.php；约定见 docs/PROTO.md

define('PROTO_DIR', __DIR__);                     // backend/proto
define('PROTO_URL_PREFIX', '/p');                 // 站点 URL 前缀：/p/<id>/...

/** 框架内可控的错误：getMessage() 给人看，getCode() 是 HTTP 状态码 */
final class ProtoError extends Exception {
    public function __construct(string $msg, int $code = 404) { parent::__construct($msg, $code); }
}

/** HTML 转义 */
function h(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if (!function_exists('json_out')) {
    /** 统一 JSON 输出（与 backend/bootstrap.php 的同名函数一致；独立部署时由这里提供） */
    function json_out(array $data, int $code = 200): void {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

/* ---------- 站点包 ---------- */

function proto_sites_dir(): string { return ROOT_DIR . '/sites'; }

/** 加载站点清单：目录名为准，补上 dir；id 不合法 / 不存在 → 404，清单坏了 → 500 */
function proto_site_load(string $id): array {
    if (!preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $id)) throw new ProtoError('站点不存在', 404);
    $dir = proto_sites_dir() . '/' . $id;
    $file = $dir . '/site.json';
    if (!is_file($file)) throw new ProtoError('站点不存在：' . $id, 404);
    $site = json_decode((string)file_get_contents($file), true);
    if (!is_array($site)) throw new ProtoError('site.json 解析失败：' . $id, 500);
    $site['id'] = $id;
    $site['dir'] = $dir;
    return $site;
}

/** 独立部署模式：加载 sites/ 下唯一的站点包 */
function proto_site_load_single(): array {
    $list = proto_site_list();
    if (count($list) !== 1) {
        throw new ProtoError('独立部署包应只包含一个站点，sites/ 下当前有 ' . count($list) . ' 个', 500);
    }
    return $list[0];
}

/** 列出所有站点（跳过隐藏目录和 _ 开头的脚手架），updated 新的在前 */
function proto_site_list(): array {
    $root = proto_sites_dir();
    if (!is_dir($root)) return [];
    $list = [];
    foreach (scandir($root) ?: [] as $name) {
        if ($name === '' || $name[0] === '.' || $name[0] === '_') continue;
        $file = "$root/$name/site.json";
        if (!is_file($file)) continue;
        $site = json_decode((string)file_get_contents($file), true);
        if (!is_array($site)) continue;
        $site['id'] = $name;
        $site['dir'] = "$root/$name";
        $list[] = $site;
    }
    usort($list, fn($a, $b) => strcmp((string)($b['updated'] ?? ''), (string)($a['updated'] ?? '')));
    return $list;
}

/** 把清单写回 site.json（原地覆盖，保持文件属主不变） */
function proto_site_save(array $site): void {
    unset($site['dir']);
    proto_write_file(proto_sites_dir() . "/$site[id]/site.json",
        proto_json($site) . "\n");
}

/* ---------- URL 与路径 ---------- */

/** 是否独立部署模式（scripts/export_site.sh 导出的包：URL 不带 /p/<id> 前缀） */
function proto_is_single(): bool {
    return defined('PROTO_SINGLE') && PROTO_SINGLE;
}

/** 站点 URL 基址：主仓库 /p/<id>/；独立部署 / */
function proto_base(array $site): string {
    if (proto_is_single()) return '/';
    return PROTO_URL_PREFIX . '/' . rawurlencode((string)$site['id']) . '/';
}

/**
 * 站内 URL。主仓库模式：/p/<id>/assets/css/site.css
 * 独立部署模式（站点包 site.json 的 clean_urls 开关）：
 *   universal（默认，零配置）：视图 /changelog.php（跳板文件）、接口 /api.php?name=x，
 *     样式 / 图片直接指向导出时平铺的真实文件 /assets/… /media/… /_static/…
 *   clean（需服务器 rewrite 到 index.php，Apache 由包内 .htaccess 提供）：/changelog、/api/x
 */
function proto_url(array $site, string $path = ''): string {
    $path = trim($path, '/');
    if ($path === '') return proto_base($site);
    if (!proto_is_single()) {
        return proto_base($site) . implode('/', array_map('rawurlencode', explode('/', $path)));
    }
    // 平铺的真实静态文件：media / assets / data 直接用物理路径（universal 与 clean 相同）
    if (preg_match('#^(media|assets|data)/#', $path)) {
        return '/' . implode('/', array_map('rawurlencode', explode('/', $path)));
    }
    if (preg_match('#^api/([a-z0-9][a-z0-9_-]{0,63})$#', $path, $m)) {
        return empty($site['clean_urls']) ? '/api.php?name=' . rawurlencode($m[1]) : '/api/' . $m[1];
    }
    $view = strtok($path, '/');
    $entry = (string)($site['entry'] ?? 'home');
    if ($view === $entry) return proto_base($site);
    return empty($site['clean_urls']) ? '/' . rawurlencode((string)$view) . '.php' : '/' . rawurlencode((string)$view);
}

/** 框架自带静态文件 URL：主仓库 /p/_static/<file>；独立部署 /_static/<file>（导出时已平铺成真实文件） */
function proto_static_url(string $file): string {
    return (proto_is_single() ? '' : PROTO_URL_PREFIX) . '/_static/' . rawurlencode($file);
}

/** 数据里的资源引用：media/xxx → 站点 media 路由；http(s):// 原样；其余按包内 assets/ 路径 */
function proto_res(array $site, string $ref): string {
    if (preg_match('#^https?://#', $ref)) return $ref;
    if (strpos($ref, 'media/') === 0) return proto_url($site, $ref);
    return proto_url($site, 'assets/' . $ref);
}

/** 单层文件名校验：不允许路径分隔符、..、隐藏文件 */
function proto_safe_name(string $name): bool {
    return $name !== '' && $name[0] !== '.'
        && strpos($name, '/') === false && strpos($name, '\\') === false
        && strpos($name, '..') === false && strpos($name, "\0") === false;
}

/** 把相对路径安全地解析到 $base 内的真实文件；越界或不存在 → 404 */
function proto_resolve(string $base, string $rel): string {
    if ($rel === '' || strpos($rel, "\0") !== false || strpos($rel, '\\') !== false) throw new ProtoError('非法路径', 400);
    foreach (explode('/', $rel) as $seg) {
        if ($seg === '' || $seg === '..') throw new ProtoError('非法路径', 400);
    }
    $real = realpath($base . '/' . $rel);
    $baseReal = realpath($base);
    if ($real === false || $baseReal === false || !is_file($real)
        || !str_starts_with($real, rtrim($baseReal, '/') . '/')) throw new ProtoError('文件不存在', 404);
    return $real;
}

/* ---------- 数据 ---------- */

/** 读 data/<name>.json → 数组（同一请求内缓存）；缺失或不是 JSON → 500 并点名文件 */
function proto_data(array $site, string $name): array {
    static $cache = [];
    $key = "$site[id]/$name";
    if (!array_key_exists($key, $cache)) {
        $file = proto_data_file($site, "$name.json");
        $data = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        if (!is_array($data)) throw new ProtoError("数据文件缺失或不是 JSON：data/$name.json", 500);
        $cache[$key] = $data;
    }
    return $cache[$key];
}

/** 读 data/<name> 原文（如 prompt.md） */
function proto_text(array $site, string $name): string {
    $file = proto_data_file($site, $name);
    if (!is_file($file)) throw new ProtoError("数据文件缺失：data/$name", 500);
    return (string)file_get_contents($file);
}

function proto_data_file(array $site, string $name): string {
    if (!proto_safe_name($name)) throw new ProtoError('非法数据文件名', 400);
    return "$site[dir]/data/$name";
}

/* ---------- 渲染 ---------- */

/** 路由分发核心：$route 是站点内相对路径段（api/x、data/x.json、media/f、assets/… 或视图名） */
function proto_route(array $site, array $route): void {
    $head = $route[0] ?? (string)($site['entry'] ?? 'home');
    $rest = array_slice($route, 1);
    switch ($head) {
        case 'api':
            if (count($rest) !== 1) throw new ProtoError('接口不存在', 404);
            proto_run_api($site, $rest[0]);
            return;
        case 'data':
            if (count($rest) !== 1) throw new ProtoError('数据文件不存在', 404);
            proto_serve_data($site, $rest[0]);
            return;
        case 'media':
            if (count($rest) !== 1 || !proto_safe_name($rest[0])) throw new ProtoError('文件不存在', 404);
            proto_serve_static(proto_resolve("$site[dir]/data/media", $rest[0]), 86400);
            return;
        case 'assets':
            if (!$rest) throw new ProtoError('文件不存在', 404);
            proto_serve_static(proto_resolve("$site[dir]/assets", implode('/', $rest)));
            return;
    }
    if ($rest) throw new ProtoError('页面不存在', 404);
    proto_render($site, $head);
}

/** 在独立作用域里执行模板并返回输出 */
function proto_capture(string $__file, array $__vars): string {
    extract($__vars, EXTR_SKIP);
    ob_start();
    include $__file;
    return (string)ob_get_clean();
}

/** 视图设置页面标题（layout 里读取；没设就用站点名） */
function proto_title(?string $set = null): string {
    if ($set !== null) $GLOBALS['__proto_title'] = $set;
    return (string)($GLOBALS['__proto_title'] ?? '');
}

/** 视图文件：站点包 views/<view>.php 优先，其次框架默认视图 */
function proto_view_file(array $site, string $view): ?string {
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/', $view)) return null;
    $own = "$site[dir]/views/$view.php";
    if (is_file($own)) return $own;
    $default = PROTO_DIR . "/views/$view.php";
    return is_file($default) ? $default : null;
}

/** 渲染视图，外包站点 layout.php（没有则直接输出）。视图里可用 $site，可调用 proto_title() 设标题 */
function proto_render(array $site, string $view): void {
    $file = proto_view_file($site, $view) ?? throw new ProtoError('页面不存在：' . $view, 404);
    proto_title('');
    $scope = ['site' => $site, 'view' => $view];
    $content = proto_capture($file, $scope);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    $layout = "$site[dir]/views/layout.php";
    echo is_file($layout) ? proto_capture($layout, $scope + ['content' => $content]) : $content;
}

/** 内容块：统一输出 <section id class> + 标题 + 来源标签，正文由 views/blocks/<type>.php 渲染 */
function proto_block(array $site, array $block): void {
    $type = (string)($block['type'] ?? 'richtext');
    $file = preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/', $type) ? "$site[dir]/views/blocks/$type.php" : '';
    if ($file === '' || !is_file($file)) {
        echo '<!-- 内容块未实现：' . h($type) . ' -->';
        return;
    }
    $origin = (string)($block['origin'] ?? '');
    $originTag = ['original' => '原文', 'interpret' => '本站解读'][$origin] ?? '';
    echo '<section class="block block-' . h($type) . ($originTag !== '' ? ' origin-' . h($origin) : '') . '"'
        . ' id="' . h((string)($block['id'] ?? $type)) . '">';
    if ($originTag !== '' || !empty($block['kicker']) || !empty($block['title']) || !empty($block['sub'])) {
        echo '<header class="block-head">';
        if ($originTag !== '') echo '<span class="origin-tag">' . $originTag . '</span>';
        if (!empty($block['kicker'])) echo '<p class="kicker">' . h((string)$block['kicker']) . '</p>';
        if (!empty($block['title'])) echo '<h2>' . h((string)$block['title']) . '</h2>';
        if (!empty($block['sub'])) echo '<p class="sub">' . h((string)$block['sub']) . '</p>';
        echo '</header>';
    }
    echo proto_capture($file, ['site' => $site, 'block' => $block]);
    echo '</section>';
}

/** 视图需要的框架静态资源标签（layout 里按位置输出；只有框架默认视图需要） */
function proto_head_tags(string $view): string {
    $css = ['changelog' => 'changelog.css'][$view] ?? '';
    return $css ? '<link rel="stylesheet" href="' . proto_static_url($css) . '">' : '';
}

function proto_foot_tags(string $view): string {
    $js = ['changelog' => 'changelog.js'][$view] ?? '';
    return $js ? '<script src="' . proto_static_url($js) . '" defer></script>' : '';
}

/* ---------- 接口 ---------- */

/** 合并查询参数与请求体（JSON 或表单），请求体优先 */
function proto_input(): array {
    $in = $_GET;
    $raw = (string)file_get_contents('php://input');
    if ($raw !== '') {
        $json = json_decode($raw, true);
        if (is_array($json)) $in = array_merge($in, $json);
    }
    return array_merge($in, $_POST);
}

/** 执行接口：站点包 api/<name>.php 优先，其次框架默认接口；文件 return 数组 → {ok:true, ...} */
function proto_run_api(array $site, string $name): void {
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/', $name)) throw new ProtoError('接口不存在', 404);
    $file = "$site[dir]/api/$name.php";
    if (!is_file($file)) {
        $file = PROTO_DIR . "/api/$name.php";
        if (!is_file($file)) throw new ProtoError('接口不存在：' . $name, 404);
    }
    $input = proto_input();
    header('X-Content-Type-Options: nosniff');
    ob_start();                                   // 接口里的意外输出一律丢弃，只回 JSON
    try { $result = include $file; } finally { ob_end_clean(); }
    json_out(['ok' => true] + (is_array($result) ? $result : []));
}

/* ---------- 状态存储（state/<name>.json，只有接口能读写） ---------- */

function proto_state_file(array $site, string $name): string {
    if (!preg_match('/^[a-z0-9][a-z0-9._-]{0,63}\.json$/', $name)) throw new ProtoError('非法状态文件名', 500);
    $dir = "$site[dir]/state";
    if (!is_dir($dir)) { mkdir($dir, 0777, true); chmod($dir, 0777); }   // 服务多以 root 运行：放开权限，本机账号也能整理
    return "$dir/$name";
}

/** 读状态；不存在或损坏 → $default */
function proto_state(array $site, string $name, array $default = []): array {
    $file = proto_state_file($site, $name);
    if (!is_file($file)) return $default;
    $fp = fopen($file, 'rb');
    if ($fp === false) return $default;
    flock($fp, LOCK_SH);
    $data = json_decode((string)stream_get_contents($fp), true);
    flock($fp, LOCK_UN);
    fclose($fp);
    return is_array($data) ? $data : $default;
}

/** 整体覆盖写入 */
function proto_state_save(array $site, string $name, array $data): void {
    proto_write_file(proto_state_file($site, $name), proto_json($data) . "\n");
}

/** 原子更新：加锁 → 读 → $cb 修改 → 写回。$cb 签名 fn(array $state): array */
function proto_state_update(array $site, string $name, callable $cb, array $default = []): array {
    $file = proto_state_file($site, $name);
    $new = !is_file($file);
    $fp = fopen($file, 'c+b');                    // 'c'：先加锁再截断，原地覆盖不换 inode
    if ($fp === false) throw new ProtoError("状态文件不可写：state/$name", 500);
    flock($fp, LOCK_EX);
    $data = json_decode((string)stream_get_contents($fp), true);
    $data = $cb(is_array($data) ? $data : $default);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, proto_json($data) . "\n");
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    if ($new) chmod($file, 0666);
    return $data;
}

function proto_json(array $data): string {
    return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** 写文件：有则原地覆盖（保持属主），无则新建并放开写权限 */
function proto_write_file(string $file, string $data): void {
    $new = !is_file($file);
    if (file_put_contents($file, $data, LOCK_EX) === false) throw new ProtoError('写入失败：' . basename($file), 500);
    if ($new) chmod($file, 0666);
}

/* ---------- 迭代记录（CHANGES.md） ---------- */

/** 解析 CHANGES.md：## 版本 · 日期 · 标题，正文为 ### 小节 / - 列表 / 段落；新条目在前 */
function proto_changes(array $site): array {
    $file = "$site[dir]/CHANGES.md";
    if (!is_file($file)) return [];
    $entries = [];
    $cur = null;
    $sec = null;
    $closeSec = function () use (&$cur, &$sec): void {
        if ($sec !== null && ($sec['title'] !== '' || $sec['items'] || $sec['text'])) $cur['sections'][] = $sec;
        $sec = null;
    };
    foreach (preg_split('/\r\n|\n|\r/', (string)file_get_contents($file)) ?: [] as $line) {
        if (preg_match('/^##\s+(.+?)\s*$/u', $line, $m)) {
            if ($cur !== null) { $closeSec(); $entries[] = $cur; }
            $cur = ['version' => '', 'date' => '', 'title' => '', 'sections' => []];
            foreach (preg_split('/\s*[·•|｜]\s*/u', $m[1]) ?: [] as $part) {
                $part = trim($part);
                if ($part === '') continue;
                if ($cur['version'] === '' && preg_match('/^v?\d+(\.\d+)*$/', $part)) $cur['version'] = ltrim($part, 'v');
                elseif ($cur['date'] === '' && preg_match('/^\d{4}-\d{1,2}(-\d{1,2})?$/', $part)) $cur['date'] = $part;
                else $cur['title'] = $cur['title'] === '' ? $part : $cur['title'] . ' · ' . $part;
            }
            continue;
        }
        if ($cur === null) continue;               // 第一个 ## 之前的文件标题不要
        $line = rtrim($line);
        if (preg_match('/^###\s+(.+?)\s*$/u', $line, $m2)) {
            $closeSec();
            $sec = ['title' => $m2[1], 'items' => [], 'text' => []];
        } elseif (preg_match('/^\s*[-*•]\s+(.+)$/', $line, $m3)) {
            $sec ??= ['title' => '', 'items' => [], 'text' => []];
            $sec['items'][] = $m3[1];
        } elseif ($line !== '') {
            $sec ??= ['title' => '', 'items' => [], 'text' => []];
            $sec['text'][] = $line;
        }
    }
    if ($cur !== null) { $closeSec(); $entries[] = $cur; }
    return $entries;
}

/** 轻量行内 Markdown：先转义，再识别 `代码`、**加粗**、链接 */
function proto_inline(string $text): string {
    $s = h($text);
    $s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s);
    $s = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $s);
    $s = preg_replace('~https?://[^\s<）)]+~', '<a href="$0" target="_blank" rel="noopener">$0</a>', $s);
    return (string)$s;
}

/** 在 CHANGES.md 顶部插入一条记录，并同步 site.json 的 version / updated；返回本次版本号 */
function proto_changes_append(array $site, array $entry): string {
    $title = trim((string)($entry['title'] ?? ''));
    if ($title === '') throw new ProtoError('标题必填', 400);
    $version = trim((string)($entry['version'] ?? ''), " v")
        ?: proto_version_bump((string)($site['version'] ?? '0.1.0'));
    if (!preg_match('/^\d+(\.\d+){0,3}$/', $version)) throw new ProtoError('版本号格式应为 0.2.1 这样', 400);
    $date = date('Y-m-d');

    $md = "## v$version · $date · $title\n";
    foreach (['what' => '改了什么', 'why' => '为什么', 'next' => '下一步'] as $key => $label) {
        $lines = array_values(array_filter(array_map('trim', explode("\n", (string)($entry[$key] ?? ''))), fn($l) => $l !== ''));
        if (!$lines) continue;
        $md .= "### $label\n";
        foreach ($lines as $l) $md .= '- ' . ltrim($l, "-*• \t") . "\n";
    }

    $file = "$site[dir]/CHANGES.md";
    $existing = is_file($file) ? (string)file_get_contents($file) : '';
    if (str_starts_with($existing, '## ')) {
        $out = $md . "\n" . $existing;
    } elseif (($pos = strpos($existing, "\n## ")) !== false) {
        $out = substr($existing, 0, $pos + 1) . $md . "\n" . substr($existing, $pos + 1);
    } else {
        $out = ($existing === '' ? "# 迭代记录 — {$site['title']}\n" : rtrim($existing)) . "\n\n" . $md;
    }
    proto_write_file($file, $out);

    $site['version'] = $version;
    $site['updated'] = $date;
    proto_site_save($site);
    return $version;
}

/** 末位版本号 +1：0.1.0 → 0.1.1 */
function proto_version_bump(string $version): string {
    $parts = explode('.', preg_replace('/^v/', '', $version));
    if (!ctype_digit($parts[0])) return '0.1.1';
    $parts[count($parts) - 1] = (string)((int)end($parts) + 1);
    return implode('.', $parts);
}

/* ---------- 错误输出 ---------- */

/** 接口 / AJAX 回 JSON，其余回一个简单 HTML 页 */
function proto_fail(string $msg, int $code, bool $asJson): void {
    $code = $code >= 400 && $code < 600 ? $code : 500;
    $asJson = $asJson || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    http_response_code($code);
    header('X-Content-Type-Options: nosniff');
    if ($asJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $code . '</title></head>'
        . '<body style="font-family:-apple-system,BlinkMacSystemFont,PingFang SC,sans-serif;max-width:640px;margin:12vh auto;padding:0 20px;color:#2a2420">'
        . '<h1 style="font-size:22px">原型站 · ' . $code . '</h1>'
        . '<p style="color:#6f655c;line-height:1.7">' . h($msg) . '</p>'
        . '<p><a href="/">返回首页</a></p></body></html>';
    exit;
}
