<?php
// 提示词全文接口：支持 ?file=prompt-1.md 单份获取，或默认合并返回 data/prompt*.md
// 运行时框架已注入 $site 与 $input
$dir = "$site[dir]/data";
$req = trim((string)($input['file'] ?? ''));

if ($req !== '') {
    if (!preg_match('/^prompt-[a-z0-9-]+\.md$/', $req)) {
        throw new ProtoError('无效的提示词文件名', 400);
    }
    $path = proto_resolve($dir, $req);
    if (!$path || !is_file($path)) {
        throw new ProtoError('提示词文件不存在', 404);
    }
    return ['file' => $req, 'text' => trim((string)file_get_contents($path))];
}

$files = glob("$dir/prompt*.md") ?: [];
natcasesort($files);
$parts = [];
foreach ($files as $f) {
    $t = trim((string)file_get_contents($f));
    if ($t !== '') $parts[] = $t;
}
if (!$parts) throw new ProtoError('本站没有提示词文件', 404);
return ['text' => implode("\n\n---\n\n", $parts)];
