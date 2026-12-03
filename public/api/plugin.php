<?php
// 插件系统薄接口（JSON / 静态资源 / ZIP 下载 / 插件专属接口调度）
require dirname(__DIR__, 2) . '/backend/bootstrap.php';
require ROOT_DIR . '/backend/proto/lib.php';
require ROOT_DIR . '/backend/proto/catalog.php';
enforce_auth();

$action = (string)($_REQUEST['action'] ?? 'list');
$id = (string)($_REQUEST['id'] ?? '');

switch ($action) {
    case 'list': {
        $plugins = array_map(static function (array $p): array {
            unset($p['abs_path']);
            return $p;
        }, plugin_list_all());
        json_out([
            'ok' => true,
            'slots' => plugin_slots_meta(),
            'plugins' => $plugins,
        ]);
    }

    case 'bundle':
        json_out(plugin_bundle_enabled());

    case 'asset':
        plugin_serve_asset($id, (string)($_GET['file'] ?? ''));
        break;

    case 'download':
        plugin_download_zip($id);
        break;

    case 'read_file':
        json_out(plugin_read_file($id, (string)($_GET['file'] ?? '')));

    case 'save_file': {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_out(['ok' => false, 'msg' => '仅支持 POST 写入'], 405);
        }
        $raw = file_get_contents('php://input');
        $json = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        $in = is_array($json) ? $json : $_POST;
        json_out(plugin_write_file(
            (string)($in['id'] ?? $id),
            (string)($in['file'] ?? ''),
            (string)($in['content'] ?? '')
        ));
    }

    case 'update': {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_out(['ok' => false, 'msg' => '仅支持 POST 更新'], 405);
        }
        $raw = file_get_contents('php://input');
        $json = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        $in = is_array($json) ? $json : $_POST;
        json_out(plugin_update_state((string)($in['id'] ?? $id), $in));
    }

    case 'call': {
        $op = (string)($_REQUEST['op'] ?? 'default');
        $raw = file_get_contents('php://input');
        $json = (is_string($raw) && $raw !== '') ? json_decode($raw, true) : null;
        $params = array_merge($_GET, $_POST, is_array($json) ? $json : []);
        json_out(plugin_call_api($id, $op, $params));
    }

    default:
        json_out(['ok' => false, 'msg' => '未知插件操作：' . $action], 400);
}
