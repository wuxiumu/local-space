<?php
/**
 * PHP 内置服务器路由：
 *  - "/"            -> 首页 index.html（纯 HTML）
 *  - 真实存在的文件  -> 按原样处理（HTML/CSS/JS、/api/*.php 等）
 *  - 其余路径        -> 404（避免内置服务器把未知路径兜底成首页）
 */
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($uri === '/' || $uri === '/index.php') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    return true;
}

// 路由脚本本身不允许被直接访问
if ($uri === '/router.php') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '404 Not Found';
    return true;
}

$file = __DIR__ . $uri;
if (is_file($file)) {
    return false;
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo '404 Not Found';
return true;
