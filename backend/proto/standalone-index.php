<?php
/**
 * 独立部署入口（scripts/export_site.sh 会把它复制为 dist/<id>/index.php）：
 * 整个导出目录就是一个自包含的 PHP 站点，放到任何 PHP 8.0+ 环境都能跑：
 *   php -S 0.0.0.0:8080 index.php           # 内置服务器试跑（等价于 rewrite 全接管）
 *   Apache                                  # universal 模式零配置；.htaccess 提供 clean URL
 *   Nginx + PHP-FPM                         # universal 模式零配置；clean URL 配置见包内 README
 * 默认 universal 模式：静态资源已平铺成真实文件，视图 / 接口走 <view>.php / api.php 跳板；
 * 站点包 site.json 设 "clean_urls": true 并配置 rewrite 后用干净链接。
 * 部署要点（可写目录、封禁 /sites/ /proto/）见包内 README.md。
 */
define('ROOT_DIR', __DIR__);
define('PROTO_SINGLE', true);
require __DIR__ . '/proto/dispatch.php';
