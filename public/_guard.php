<?php
/**
 * 可选 HTTP Basic 认证守卫。
 * 在 config/auth.php 中配置（参考 config/auth.example.php），
 * 未创建 auth.php 或 enabled=false 时不启用。
 */
$authFile = dirname(__DIR__) . '/config/auth.php';
if (!is_file($authFile)) { return; }

$cfg = require $authFile;
if (empty($cfg['enabled'])) { return; }

$user = $_SERVER['PHP_AUTH_USER'] ?? '';
$pass = $_SERVER['PHP_AUTH_PW'] ?? '';
$okUser = isset($cfg['user']) && hash_equals((string)$cfg['user'], (string)$user);
$okPass = !empty($cfg['password_hash']) && password_verify((string)$pass, (string)$cfg['password_hash']);

if (!$okUser || !$okPass) {
    header('WWW-Authenticate: Basic realm="Sites"');
    http_response_code(401);
    echo '未授权访问';
    exit;
}
