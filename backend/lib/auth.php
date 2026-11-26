<?php
// 可选 HTTP Basic 认证：config/auth.php 存在且 enabled=true 时生效
function enforce_auth(): void {
    $file = ROOT_DIR . '/config/auth.php';
    if (!is_file($file)) return;
    $cfg = require $file;
    if (empty($cfg['enabled'])) return;

    $user = $_SERVER['PHP_AUTH_USER'] ?? '';
    $pass = $_SERVER['PHP_AUTH_PW'] ?? '';
    $okUser = isset($cfg['user']) && hash_equals((string)$cfg['user'], (string)$user);
    $okPass = !empty($cfg['password_hash']) && password_verify((string)$pass, (string)$cfg['password_hash']);

    if (!$okUser || !$okPass) {
        header('WWW-Authenticate: Basic realm="Sites"');
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'msg' => '未授权访问'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
