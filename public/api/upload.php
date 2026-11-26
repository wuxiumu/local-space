<?php
// 分块上传 API（配合 public/assets/vendor/resumable.min.js）：
//   GET  ?resumableChunkNumber=N&resumableIdentifier=X  -> 分块已存在 ? 200 : 404
//   POST (multipart, file=N.part)                       -> 保存分块 200/500
//   POST (无 file，带 resumableIdentifier/dir/name)     -> 合并分块（JSON）
require dirname(__DIR__, 2) . '/backend/bootstrap.php';
require ROOT_DIR . '/backend/lib/upload.php';
enforce_auth();

$id = up_id((string)($_REQUEST['resumableIdentifier'] ?? $_REQUEST['resumableFilename'] ?? ''));
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// 分块探测
if ($method === 'GET' && isset($_GET['resumableChunkNumber'])) {
    http_response_code(up_chunk_exists($id, (int)$_GET['resumableChunkNumber']) ? 200 : 404);
    exit;
}

// 保存分块
if ($method === 'POST' && isset($_FILES['file'])) {
    $ok = up_save_chunk($_FILES['file'], $id, (int)($_REQUEST['resumableChunkNumber'] ?? 1));
    http_response_code($ok ? 200 : 500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $ok], JSON_UNESCAPED_UNICODE);
    exit;
}

// 合并
json_out(up_merge($id, (string)($_REQUEST['dir'] ?? ''), (string)($_REQUEST['name'] ?? '')));
