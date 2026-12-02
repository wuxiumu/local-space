<?php
/**
 * 原型站入口，两种用法：
 *  ① 主仓库：public/router.php 把 /p/ 前缀转发到这里 —— 多站点，URL 形如 /p/<id>/...
 *  ② 独立部署：scripts/export_site.sh 导出的 dist/<id>/index.php 先定义 ROOT_DIR 和
 *     PROTO_SINGLE 再引入本文件 —— 单站点，URL 就是站点路径（/ 即首页）
 *
 * 路由（两种模式一致，只差 /p/<id> 前缀）：
 *   /                 → 入口视图（site.json 的 entry，默认 home）
 *   /<view>           → 视图：站点包 views/ 优先，其次框架默认视图
 *   /api/<name>       → 接口：站点包 api/ 优先，其次框架默认接口，统一回 JSON
 *   /data/<name>.json → 数据文件只读
 *   /media/<file>     → data/media/ 里的图片
 *   /assets/<path>    → 包内 assets/ 静态文件
 *   /_static/<file>   → 框架自带静态文件（backend/proto/assets/）
 *
 * 安全边界：id / 视图名 / 接口名走白名单正则；静态文件 realpath 必须落在包内目录且过扩展名
 * 白名单；site.json / views/ / api/ 源码 / state/ / data/raw/ 没有路由，HTTP 拿不到。
 */
require __DIR__ . '/lib.php';
require __DIR__ . '/static.php';

if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', dirname(__DIR__, 2));   // 主仓库布局 backend/proto/dispatch.php
}
$single = proto_is_single();
$route = [];
$isApi = false;

try {
    if ($single && (defined('PROTO_ROUTE_VIEW') || defined('PROTO_ROUTE_API'))) {
        // 跳板文件（export_site.sh 生成的 changelog.php / api.php）：路由由跳板直接指定，
        // 不依赖 REQUEST_URI 和 rewrite，任何能执行 PHP 的服务器（nginx / Apache）都能用
        $seg = defined('PROTO_ROUTE_API') ? ['api', (string)PROTO_ROUTE_API] : [(string)PROTO_ROUTE_VIEW];
        $site = proto_site_load_single();
        $route = $seg;
    } else {
        $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        if ($single && $path === '/index.php') $path = '/';   // 直接访问 /index.php 当作首页
        $seg = array_values(array_filter(explode('/', trim($path, '/')), 'strlen'));

        if ($single) {
            // 兼容跳板形态的 URL：rewrite 接管时（内置服务器 router 模式）把 /x.php、/api.php?name=x 还原成路由段
            if (($seg[0] ?? '') === 'api.php' && isset($_GET['name'])) {
                $seg = ['api', (string)$_GET['name']];
            } elseif (isset($seg[0]) && preg_match('/^([a-z0-9][a-z0-9_-]{0,63})\.php$/', $seg[0], $m)) {
                $seg = [$m[1]];
            }
            if (($seg[0] ?? '') === '_static') {              // 平铺后是真实文件，这里只是兜底
                if (count($seg) !== 2) throw new ProtoError('文件不存在', 404);
                proto_serve_static(proto_resolve(PROTO_DIR . '/assets', $seg[1]), 86400);
            }
            $site = proto_site_load_single();
            $route = $seg;
        } else {
            array_shift($seg);                                 // 去掉 'p' 前缀段
            if (($seg[0] ?? '') === '_static') {
                if (count($seg) !== 2) throw new ProtoError('文件不存在', 404);
                proto_serve_static(proto_resolve(PROTO_DIR . '/assets', $seg[1]), 86400);
            }
            $site = proto_site_load($seg[0] ?? '');
            $route = array_slice($seg, 1);
        }
    }
    $isApi = ($route[0] ?? '') === 'api';
    proto_route($site, $route);
} catch (ProtoError $e) {
    proto_fail($e->getMessage(), $e->getCode(), $isApi);
} catch (Throwable $e) {
    proto_fail('原型站出错：' . $e->getMessage() . '（' . basename($e->getFile()) . ':' . $e->getLine() . '）', 500, $isApi);
}
