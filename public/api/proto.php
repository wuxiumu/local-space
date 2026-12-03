<?php
// 原型站 API（JSON）：/api/proto.php?action=list[&q=&category=&type=&sort=&offset=&limit=]
require dirname(__DIR__, 2) . '/backend/bootstrap.php';
require ROOT_DIR . '/backend/proto/lib.php';
require ROOT_DIR . '/backend/proto/catalog.php';
enforce_auth();

if (($_REQUEST['action'] ?? 'list') !== 'list') {
    json_out(['ok' => false, 'msg' => '未知操作：' . (string)($_REQUEST['action'] ?? '')]);
}

json_out(proto_catalog_query($_GET));
