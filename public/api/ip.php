<?php
// IP API：返回当前局域网 IP 与站点地址
require dirname(__DIR__, 2) . '/backend/bootstrap.php';
enforce_auth();
json_out([
    'ok' => true,
    'ip' => detect_lan_ip(),
    'url' => site_url(),
]);
