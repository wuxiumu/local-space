<?php
// 家庭陪伴日记接口：GET 返回历史打卡与徽章统计；POST 新增一条亲子高质量陪伴记录（存 state/diary.json）
// 运行时框架已注入 $site 与 $input

$default = ['stars' => 0, 'entries' => []];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
    $action = (string)($input['action'] ?? 'add');

    if ($action === 'star') {
        $delta = max(1, min(5, (int)($input['delta'] ?? 1)));
        $state = proto_state_update($site, 'diary.json', function ($s) use ($delta) {
            $s['stars'] = (int)($s['stars'] ?? 0) + $delta;
            if (!isset($s['entries']) || !is_array($s['entries'])) $s['entries'] = [];
            return $s;
        }, $default);
        return ['stars' => (int)$state['stars'], 'count' => count($state['entries'])];
    }

    $kid = mb_substr(trim((string)($input['kid'] ?? '宝贝')), 0, 16);
    $game = mb_substr(trim((string)($input['game'] ?? '高质量陪伴')), 0, 24);
    $mood = mb_substr(trim((string)($input['mood'] ?? '🌟 玩得超开心')), 0, 24);
    $note = mb_substr(trim((string)($input['note'] ?? '')), 0, 200);
    if ($note === '') {
        $note = "和 {$kid} 一起玩了「{$game}」，度过了专注又开心的高质量陪伴时光！";
    }

    $entry = [
        'id'   => bin2hex(random_bytes(4)),
        'time' => date('Y-m-d H:i'),
        'kid'  => $kid ?: '宝贝',
        'game' => $game ?: '高质量陪伴',
        'mood' => $mood ?: '🌟 玩得超开心',
        'note' => $note,
    ];

    $state = proto_state_update($site, 'diary.json', function ($s) use ($entry) {
        $entries = is_array($s['entries'] ?? null) ? $s['entries'] : [];
        array_unshift($entries, $entry);
        $s['entries'] = array_slice($entries, 0, 60);
        $s['stars'] = (int)($s['stars'] ?? 0) + 1;
        return $s;
    }, $default);

    return [
        'stars'   => (int)($state['stars'] ?? 0),
        'entries' => $state['entries'] ?? [],
    ];
}

$state = proto_state($site, 'diary.json', $default);
return [
    'stars'   => (int)($state['stars'] ?? 0),
    'entries' => is_array($state['entries'] ?? null) ? $state['entries'] : [],
];
