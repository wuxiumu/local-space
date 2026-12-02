<?php
// 帖文弹窗接口：GET api/post?id=<数字id> → {ok, post:{…}, detail_url}
// 供首页瀑布流点击卡片时的弹窗取全文；只读，id 走数字白名单，不拼路径
require_once dirname(__DIR__) . '/lib.php';

$in = proto_input();
$id = preg_replace('/\D/', '', (string)($in['id'] ?? ''));
if ($id === '') throw new ProtoError('缺少帖文 id', 400);

$posts = hx_posts($site);
$known = [];
foreach ($posts as $p) $known[(string)$p['id']] = true;

$hit = null;
foreach ($posts as $p) {
    if ((string)$p['id'] === $id) { $hit = $p; break; }
}
if ($hit === null) throw new ProtoError('帖文不存在或尚未同步', 404);

$media = [];
foreach ((array)($hit['media'] ?? []) as $x) {
    $src = !empty($x['local_file']) ? proto_res($site, (string)$x['local_file']) : '';
    $media[] = [
        'type' => (string)($x['type'] ?? 'photo'),
        'local' => $src,
        'url' => (string)($x['url'] ?? ''),
    ];
}

$refs = [];
foreach ((array)($hit['referenced_tweets'] ?? []) as $r) {
    $rid = (string)($r['id'] ?? '');
    if ($rid === '') continue;
    $refs[] = ['id' => $rid, 'kind' => (string)($r['type'] ?? ''), 'known' => isset($known[$rid])];
}

[$bodyHtml, $inline] = hx_body_mixed($site, $hit);

return [
    'detail_url' => proto_url($site, 'post') . '?id=' . $id,
    'post' => [
        'body_html' => $bodyHtml,
        'inline_media' => $inline,
        'id' => (string)$hit['id'],
        'type' => (string)($hit['type'] ?? '原创'),
        'date' => hx_time($hit['created_at'] ?? null),
        'url' => (string)($hit['url'] ?? ''),
        'text' => (string)($hit['text'] ?? ''),
        'article_title' => $hit['article_title'] ?? null,
        'text_source' => (string)($hit['text_source'] ?? ''),
        'metrics' => $hit['public_metrics'] ?? [],
        'media' => $media,
        'refs' => $refs,
        'reply_count' => (int)(($hit['public_metrics']['reply_count'] ?? 0)),
        'comments_collected' => count((array)($hit['comments'] ?? [])),
    ],
];
