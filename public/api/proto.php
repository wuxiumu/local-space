<?php
// 原型站 API（JSON）：/api/proto.php?action=list → sites[]，首页「原型站」区块用
require dirname(__DIR__, 2) . '/backend/bootstrap.php';
require ROOT_DIR . '/backend/proto/lib.php';
enforce_auth();

if (($_REQUEST['action'] ?? 'list') !== 'list') {
    json_out(['ok' => false, 'msg' => '未知操作：' . (string)($_REQUEST['action'] ?? '')]);
}

$sites = [];
foreach (proto_site_list() as $s) {
    $sites[] = [
        'id' => $s['id'],
        'title' => (string)($s['title'] ?? $s['id']),
        'desc' => (string)($s['desc'] ?? ''),
        'type' => (string)($s['type'] ?? ''),
        'version' => (string)($s['version'] ?? ''),
        'updated' => (string)($s['updated'] ?? ''),
        'url' => proto_url($s),
    ];
}
json_out(['ok' => true, 'sites' => $sites]);
