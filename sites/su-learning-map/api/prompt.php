<?php
// 提示词全文：把 data/prompt*.md 按文件名顺序拼好返回，供复制按钮用
// 运行时框架已注入 $site；文件都在 data/ 下，站点包生成时写入
$dir = "$site[dir]/data";
$files = glob("$dir/prompt*.md") ?: [];
natcasesort($files);
$parts = [];
foreach ($files as $f) {
    $t = trim((string)file_get_contents($f));
    if ($t !== '') $parts[] = $t;
}
if (!$parts) throw new ProtoError('本站没有提示词文件', 404);
return ['text' => implode("\n\n", $parts)];
