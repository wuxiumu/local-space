<?php
// 后端引导：路径常量 + 公共函数 + 模块加载
define('ROOT_DIR', dirname(__DIR__));            // 项目根目录
define('PUBLIC_DIR', ROOT_DIR . '/public');      // Web 根目录（唯一对外可见）
define('STORAGE_DIR', ROOT_DIR . '/storage');    // 文件管理数据根目录（Web 根之外）
define('PLUGINS_DIR', ROOT_DIR . '/plugins');    // 首页与扩展插件包根目录（Web 根之外）
define('DATA_DIR', ROOT_DIR . '/data');          // 站点运行配置与插件状态根目录（Web 根之外）

if (!is_dir(STORAGE_DIR)) { @mkdir(STORAGE_DIR, 0777, true); }
if (!is_dir(DATA_DIR))    { @mkdir(DATA_DIR, 0777, true); }

function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

require __DIR__ . '/lib/config.php';
require __DIR__ . '/lib/ip.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/files.php';
require __DIR__ . '/lib/system.php';
require __DIR__ . '/lib/plugins.php';
require __DIR__ . '/controllers/api.php';
