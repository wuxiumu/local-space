<?php
// 站点接口：GET 读计数；POST 加 1 → {ok, count}
// 计数存在 state/like.json；POST 走原子更新（加锁 → 读 → 改 → 写），并发时不丢数
// 运行时框架已注入 $site（站点清单）和 $input（合并后的请求参数）
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $state = proto_state_update($site, 'like.json', fn($s) => ['count' => (int)($s['count'] ?? 0) + 1], ['count' => 0]);
} else {
    $state = proto_state($site, 'like.json', ['count' => 0]);
}
return ['count' => (int)($state['count'] ?? 0)];
