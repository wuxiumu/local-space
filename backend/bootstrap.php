<?php
// 后端引导：路径常量 + 公共函数 + 模块加载
define('ROOT_DIR', dirname(__DIR__));            // /Users/mac/Sites
define('PUBLIC_DIR', ROOT_DIR . '/public');      // Web 根目录
define('STORAGE_DIR', ROOT_DIR . '/storage');    // 文件管理数据根目录（Web 根之外）

if (!is_dir(STORAGE_DIR)) { mkdir(STORAGE_DIR, 0777, true); }

function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/lib/ip.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/files.php';
require __DIR__ . '/controllers/api.php';
