<?php
// 文件 API（JSON）：/api/file.php?action=list|read|save|create|rename|delete|upload&dir=...
// 下载走 action=download，二进制流输出。
require dirname(__DIR__, 2) . '/backend/bootstrap.php';
enforce_auth();

$action = (string)($_REQUEST['action'] ?? 'list');

if ($action === 'download') {
    f_stream_download(f_norm((string)($_GET['dir'] ?? '')) . '/' . (string)($_GET['file'] ?? ''));
}

$input = $_REQUEST;
$raw = file_get_contents('php://input');
if ($raw) {
    $json = json_decode($raw, true);
    if (is_array($json)) $input = array_merge($input, $json);
}

json_out(api_dispatch($action, $input));
