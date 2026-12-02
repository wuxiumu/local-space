<?php
// 框架默认接口：POST 追加一条迭代记录（写进 CHANGES.md 顶部，同步 site.json 的 version / updated）
// 入参：title 必填；what / why / next 为多行文本，每行一条；version 可选，留空自动递增末位
// 运行时框架已注入 $site（站点清单）和 $input（合并后的请求参数）
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') throw new ProtoError('请用 POST 提交', 405);

$field = function (string $key, int $maxBytes) use ($input): string {
    $v = trim((string)($input[$key] ?? ''));
    if (strlen($v) > $maxBytes) throw new ProtoError("$key 超长（上限 $maxBytes 字节）", 400);
    return $v;
};

$version = proto_changes_append($site, [
    'title' => $field('title', 360),
    'version' => $field('version', 20),
    'what' => $field('what', 4000),
    'why' => $field('why', 2000),
    'next' => $field('next', 2000),
]);

return ['version' => $version, 'updated' => date('Y-m-d')];
