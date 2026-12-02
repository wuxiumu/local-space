<?php
// 框架默认接口：连通性测试 → {ok, pong, site, version, time}
return ['pong' => true, 'site' => $site['id'], 'version' => (string)($site['version'] ?? ''), 'time' => date('c')];
