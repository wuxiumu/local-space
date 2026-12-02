<?php
// 站点接口：GET 最新 5 条；POST {text} 追加一条 → {ok, list[]}
// 存在 state/feedback.json（[{text, time}, ...]，新的在前，最多留 100 条）
// 运行时框架已注入 $site（站点清单）和 $input（合并后的请求参数）
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $text = trim((string)($input['text'] ?? ''));
    if ($text === '') throw new ProtoError('留言不能为空', 400);
    if (mb_strlen($text) > 300) throw new ProtoError('留言最多 300 字', 400);
    proto_state_update($site, 'feedback.json', fn($list) => array_merge(
        [['text' => $text, 'time' => date('c')]],
        array_slice(array_values(array_filter(is_array($list) ? $list : [], 'is_array')), 0, 99)
    ), []);
}

$list = proto_state($site, 'feedback.json', []);
return ['list' => array_slice(array_values(array_filter(is_array($list) ? $list : [], 'is_array')), 0, 5)];
