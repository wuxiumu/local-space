<?php
// 返回纯 Markdown 原文，供「复制原文」按钮使用
$file = (string)($input['file'] ?? 'original.md');
if (!preg_match('/^[a-z0-9._-]+\.md$/i', $file)) {
    throw new ProtoError('非法文件名', 400);
}
$text = trim(proto_text($site, $file));
return ['file' => $file, 'text' => $text];
