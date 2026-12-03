<?php
// 通用站点配置 API（JSON）：GET 读取配置，POST action=save 保存配置
require dirname(__DIR__, 2) . '/backend/bootstrap.php';
enforce_auth();

$action = (string)($_REQUEST['action'] ?? 'get');
if ($action === 'save' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
    $payload = is_array($json) ? $json : $_POST;
    json_out(site_config_save($payload));
}

json_out([
    'ok' => true,
    'config' => site_config(),
]);
