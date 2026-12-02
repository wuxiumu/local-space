<?php
// 站点接口：GET → 完整提示词 {ok, text, chars, sections[]}
// 读 data/prompt-audio.md，按【】小节切开；页面上的「复制全文」按钮从这里取文本
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') throw new ProtoError('请用 GET 读取', 405);

$text = proto_text($site, 'prompt-audio.md');
$sections = [];
foreach (preg_split('/\r\n|\n|\r/', $text) as $ln) {
    if (preg_match('/^(【.+】)/u', trim($ln), $m)) $sections[] = $m[1];
}
return ['text' => $text, 'chars' => preg_match_all('/\S/u', $text), 'sections' => $sections];
