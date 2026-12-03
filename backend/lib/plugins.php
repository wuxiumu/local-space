<?php
// 首页与功能模块插件引擎：扫描 plugins/<id>/、合并运行状态、安全分发资源/接口、在线编辑与 ZIP 打包下载

function plugin_slots_meta(): array {
    return [
        [
            'id' => 'nav-extra',
            'name' => '顶部导航扩展位',
            'desc' => '位于固定搜索导航栏右侧，适合放置轻量快捷按钮或状态指示器',
            'selector' => '[data-plugin-slot="nav-extra"]',
        ],
        [
            'id' => 'dashboard',
            'name' => '首屏大屏监控区',
            'desc' => '首页最上方宽屏面板区域，适合运行状态监控、KPI 仪表盘、公告横幅等',
            'selector' => '[data-plugin-slot="dashboard"]',
        ],
        [
            'id' => 'main',
            'name' => '主内容展示区',
            'desc' => '首页核心内容流区域，适合图文卡片库、书签网格、工具集、无限下拉列表等',
            'selector' => '[data-plugin-slot="main"]',
        ],
        [
            'id' => 'footer-top',
            'name' => '底部扩展工作区',
            'desc' => '主内容区下方与页脚之间，适合快捷工作区、开源指引、友链或扩展卡片',
            'selector' => '[data-plugin-slot="footer-top"]',
        ],
    ];
}

function plugin_valid_id(string $id): bool {
    return (bool)preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $id);
}

function plugin_state_path(): string {
    return DATA_DIR . '/plugins-state.json';
}

function plugin_state_load(): array {
    $file = plugin_state_path();
    if (!is_file($file)) return [];
    $data = json_decode((string)@file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function plugin_state_save(array $state): bool {
    if (!is_dir(DATA_DIR)) @mkdir(DATA_DIR, 0775, true);
    return @file_put_contents(
        plugin_state_path(),
        json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n"
    ) !== false;
}

function plugin_dir(string $id): ?string {
    if (!plugin_valid_id($id)) return null;
    $dir = PLUGINS_DIR . '/' . $id;
    return is_dir($dir) ? $dir : null;
}

function plugin_resolve_file(string $id, string $rel): ?string {
    $dir = plugin_dir($id);
    if ($dir === null) return null;
    $rel = ltrim(str_replace('\\', '/', $rel), '/');
    if ($rel === '' || strpos($rel, '..') !== false) return null;

    // 只允许常见插件文本/资源扩展名
    if (!preg_match('/^[A-Za-z0-9._\/-]+\.(json|md|html|css|js|php|svg|png|jpg|jpeg|webp)$/i', $rel)) {
        return null;
    }
    $full = $dir . '/' . $rel;
    $realDir = realpath($dir);
    $realFile = realpath($full);
    if ($realDir === false || $realFile === false || !is_file($realFile)) return null;
    if (strpos($realFile, $realDir . DIRECTORY_SEPARATOR) !== 0) return null;
    return $realFile;
}

function plugin_load_one(string $id, ?array $stateMap = null): ?array {
    $dir = plugin_dir($id);
    if ($dir === null) return null;
    $manifestFile = "$dir/plugin.json";
    if (!is_file($manifestFile)) return null;

    $raw = json_decode((string)@file_get_contents($manifestFile), true);
    if (!is_array($raw)) return null;

    $states = $stateMap ?? plugin_state_load();
    $override = is_array($states[$id] ?? null) ? $states[$id] : [];

    $defaultConfig = is_array($raw['config'] ?? null) ? $raw['config'] : [];
    $overrideConfig = is_array($override['config'] ?? null) ? $override['config'] : [];
    $config = array_merge($defaultConfig, $overrideConfig);

    $slot = (string)($override['slot'] ?? ($raw['slot'] ?? 'main'));
    $order = (int)($override['order'] ?? ($raw['order'] ?? 50));
    $enabled = array_key_exists('enabled', $override)
        ? (bool)$override['enabled']
        : (bool)($raw['enabled'] ?? true);

    $filesDecl = is_array($raw['files'] ?? null) ? $raw['files'] : [];
    $viewFile = (string)($filesDecl['view'] ?? 'view.html');
    $styleFile = (string)($filesDecl['style'] ?? 'style.css');
    $scriptFile = (string)($filesDecl['script'] ?? 'script.js');
    $apiFile = (string)($filesDecl['api'] ?? 'api.php');
    $readmeFile = (string)($filesDecl['readme'] ?? 'README.md');

    // 扫描包内可编辑文件清单（便于后台 CodeMirror 编辑和 AI 定位）
    $editable = [];
    foreach (['plugin.json', $readmeFile, $viewFile, $styleFile, $scriptFile, $apiFile] as $f) {
        if ($f !== '' && is_file("$dir/$f") && !in_array($f, $editable, true)) {
            $editable[] = $f;
        }
    }

    return [
        'id' => $id,
        'name' => (string)($raw['name'] ?? $id),
        'version' => (string)($raw['version'] ?? '1.0.0'),
        'description' => (string)($raw['description'] ?? ''),
        'author' => (string)($raw['author'] ?? 'Community'),
        'slot' => $slot,
        'order' => $order,
        'enabled' => $enabled,
        'ai_hint' => (string)($raw['ai_hint'] ?? ''),
        'path' => 'plugins/' . $id,
        'abs_path' => $dir,
        'config' => $config,
        'default_config' => $defaultConfig,
        'has_view' => is_file("$dir/$viewFile"),
        'has_style' => is_file("$dir/$styleFile"),
        'has_script' => is_file("$dir/$scriptFile"),
        'has_api' => is_file("$dir/$apiFile"),
        'has_readme' => is_file("$dir/$readmeFile"),
        'files' => [
            'view' => $viewFile,
            'style' => $styleFile,
            'script' => $scriptFile,
            'api' => $apiFile,
            'readme' => $readmeFile,
        ],
        'editable_files' => $editable,
        'assets' => [
            'style_url' => is_file("$dir/$styleFile") ? '/api/plugin.php?action=asset&id=' . rawurlencode($id) . '&file=' . rawurlencode($styleFile) : '',
            'script_url' => is_file("$dir/$scriptFile") ? '/api/plugin.php?action=asset&id=' . rawurlencode($id) . '&file=' . rawurlencode($scriptFile) : '',
            'readme_url' => is_file("$dir/$readmeFile") ? '/api/plugin.php?action=asset&id=' . rawurlencode($id) . '&file=' . rawurlencode($readmeFile) : '',
            'download_url' => '/api/plugin.php?action=download&id=' . rawurlencode($id),
            'api_url' => is_file("$dir/$apiFile") ? '/api/plugin.php?action=call&id=' . rawurlencode($id) : '',
        ],
    ];
}

function plugin_list_all(): array {
    if (!is_dir(PLUGINS_DIR)) return [];
    $states = plugin_state_load();
    $list = [];
    foreach (scandir(PLUGINS_DIR) ?: [] as $name) {
        if ($name === '' || $name[0] === '.' || $name[0] === '_') continue;
        $p = plugin_load_one($name, $states);
        if ($p !== null) $list[] = $p;
    }
    usort($list, static fn($a, $b) => ($a['order'] <=> $b['order']) ?: strcmp($a['id'], $b['id']));
    return $list;
}

/** 首页插件宿主一次性拉取的启用的插件渲染包 */
function plugin_bundle_enabled(): array {
    $enabled = [];
    foreach (plugin_list_all() as $p) {
        if (!$p['enabled']) continue;
        $viewHtml = '';
        if ($p['has_view']) {
            $vf = plugin_resolve_file($p['id'], $p['files']['view']);
            if ($vf !== null) $viewHtml = (string)@file_get_contents($vf);
        }
        $p['view_html'] = $viewHtml;
        unset($p['abs_path']);
        $enabled[] = $p;
    }
    return [
        'ok' => true,
        'config' => site_config(),
        'slots' => plugin_slots_meta(),
        'plugins' => $enabled,
    ];
}

function plugin_update_state(string $id, array $patch): array {
    $plugin = plugin_load_one($id);
    if ($plugin === null) {
        return ['ok' => false, 'msg' => '插件不存在：' . $id];
    }
    $states = plugin_state_load();
    $cur = is_array($states[$id] ?? null) ? $states[$id] : [];

    if (array_key_exists('enabled', $patch)) {
        $cur['enabled'] = filter_var($patch['enabled'], FILTER_VALIDATE_BOOLEAN);
    }
    if (array_key_exists('order', $patch)) {
        $cur['order'] = (int)$patch['order'];
    }
    if (array_key_exists('slot', $patch)) {
        $validSlots = array_column(plugin_slots_meta(), 'id');
        $slot = trim((string)$patch['slot']);
        if (in_array($slot, $validSlots, true)) {
            $cur['slot'] = $slot;
        }
    }
    if (array_key_exists('config', $patch) && is_array($patch['config'])) {
        $cur['config'] = $patch['config'];
    }

    $states[$id] = $cur;
    if (!plugin_state_save($states)) {
        return ['ok' => false, 'msg' => '保存插件状态失败，请检查 data/ 目录写权限'];
    }
    $updated = plugin_load_one($id, $states);
    if ($updated) unset($updated['abs_path']);
    return ['ok' => true, 'msg' => '插件状态已更新', 'plugin' => $updated];
}

function plugin_read_file(string $id, string $file): array {
    $resolved = plugin_resolve_file($id, $file);
    if ($resolved === null) {
        return ['ok' => false, 'msg' => '文件不存在或不允许读取'];
    }
    return [
        'ok' => true,
        'id' => $id,
        'file' => $file,
        'path' => 'plugins/' . $id . '/' . ltrim($file, '/'),
        'content' => (string)@file_get_contents($resolved),
    ];
}

function plugin_write_file(string $id, string $file, string $content): array {
    $resolved = plugin_resolve_file($id, $file);
    if ($resolved === null) {
        return ['ok' => false, 'msg' => '文件不存在或不允许写入'];
    }
    if ($file === 'plugin.json') {
        $parsed = json_decode($content, true);
        if (!is_array($parsed)) {
            return ['ok' => false, 'msg' => 'plugin.json 格式不合法，请检查 JSON 语法'];
        }
    }
    // 原地覆盖，避免更改文件属主
    if (@file_put_contents($resolved, $content) === false) {
        return ['ok' => false, 'msg' => '写入失败，请检查目录写权限'];
    }
    return ['ok' => true, 'msg' => '已保存 ' . $file];
}

function plugin_serve_asset(string $id, string $file): void {
    $resolved = plugin_resolve_file($id, $file);
    if ($resolved === null) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo '404 Plugin Asset Not Found';
        exit;
    }
    $ext = strtolower(pathinfo($resolved, PATHINFO_EXTENSION));
    // 禁止通过 asset 接口直接泄漏 PHP 源码（编辑读取走鉴权后的 read_file JSON 接口）
    if ($ext === 'php') {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo '403 Forbidden';
        exit;
    }
    $mimes = [
        'css'  => 'text/css; charset=utf-8',
        'js'   => 'application/javascript; charset=utf-8',
        'html' => 'text/html; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'md'   => 'text/markdown; charset=utf-8',
        'svg'  => 'image/svg+xml',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
    ];
    header('Content-Type: ' . ($mimes[$ext] ?? 'application/octet-stream'));
    header('Cache-Control: no-cache');
    readfile($resolved);
    exit;
}

function plugin_download_zip(string $id): void {
    $plugin = plugin_load_one($id);
    if ($plugin === null) {
        json_out(['ok' => false, 'msg' => '插件不存在：' . $id], 404);
    }
    if (!class_exists('ZipArchive')) {
        json_out(['ok' => false, 'msg' => '当前 PHP 未启用 zip 扩展'], 500);
    }

    $tmp = tempnam(sys_get_temp_dir(), 'plugin_zip_');
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        @unlink($tmp);
        json_out(['ok' => false, 'msg' => '无法创建插件压缩包'], 500);
    }

    $baseDir = $plugin['abs_path'];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($baseDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($it as $item) {
        $name = $item->getFilename();
        if ($name === '' || $name[0] === '.') continue;
        $fullPath = $item->getPathname();
        $relPath = ltrim(substr($fullPath, strlen($baseDir)), DIRECTORY_SEPARATOR);
        $zipEntry = $id . '/' . str_replace('\\', '/', $relPath);
        if ($item->isDir()) {
            $zip->addEmptyDir($zipEntry);
        } elseif ($item->isFile()) {
            $zip->addFile($fullPath, $zipEntry);
        }
    }
    $zip->close();

    $ver = preg_replace('/[^0-9A-Za-z._-]/', '', (string)$plugin['version']);
    $filename = $id . ($ver !== '' ? '-v' . $ver : '') . '.zip';
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
}

function plugin_call_api(string $id, string $op, array $params): array {
    $plugin = plugin_load_one($id);
    if ($plugin === null) {
        return ['ok' => false, 'msg' => '插件不存在：' . $id];
    }
    if (!$plugin['has_api']) {
        return ['ok' => false, 'msg' => '该插件未提供后端接口'];
    }
    $apiFile = plugin_resolve_file($id, $plugin['files']['api']);
    if ($apiFile === null) {
        return ['ok' => false, 'msg' => '接口文件不可访问'];
    }

    $handler = (static function (string $__file, array $plugin, string $op, array $params) {
        return require $__file;
    })($apiFile, $plugin, $op, $params);

    if (is_callable($handler)) {
        $res = $handler($op, $params, $plugin);
        return is_array($res) ? $res : ['ok' => true, 'data' => $res];
    }
    return is_array($handler) ? $handler : ['ok' => true, 'data' => $handler];
}
