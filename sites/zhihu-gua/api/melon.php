<?php
// 弹窗速看接口：GET api/melon?q=<问题ID> → {emoji, topic, title, interpret[], answers[], total}
// 只回单颗瓜的数据（最多 4 条热答进弹窗），完整热答请走详情页
require_once dirname(__DIR__) . '/lib/catalog.php';
$qid = gua_question_id($input['q'] ?? null);
if ($qid === null) throw new ProtoError('非法问题 ID', 400);

$found = gua_catalog_find($site, $qid);
if ($found === null) throw new ProtoError('这颗瓜不在架上', 404);

$answers = proto_data($site, 'answers');
$ans = $answers[$qid]['answers'] ?? [];
return [
    'emoji'    => (string)($found['topic']['emoji'] ?? '🍉'),
    'topic'    => (string)($found['topic']['name'] ?? ''),
    'title'    => (string)($found['question']['title'] ?? ''),
    'followers'=> (int)($found['question']['followers'] ?? 0),
    'answers_count' => (int)($found['question']['answers'] ?? 0),
    'interpret'=> array_values($found['question']['interpret'] ?? []),
    'answers'  => array_slice($ans, 0, 4),
    'total'    => count($ans),
];
