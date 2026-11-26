<?php
// API 调度：把 action 分发到文件模块
function api_dispatch(string $action, array $in): array {
    switch ($action) {
        case 'list':
            return f_list((string)($in['dir'] ?? ''));
        case 'read':
            return f_read(f_norm((string)($in['dir'] ?? '')) . '/' . (string)($in['file'] ?? ''));
        case 'save':
            return f_save(f_norm((string)($in['dir'] ?? '')) . '/' . (string)($in['file'] ?? ''), (string)($in['content'] ?? ''));
        case 'create':
            return f_create((string)($in['dir'] ?? ''), (string)($in['kind'] ?? 'file'), (string)($in['name'] ?? ''), (string)($in['content'] ?? ''));
        case 'rename':
            return f_rename((string)($in['dir'] ?? ''), (string)($in['old'] ?? ''), (string)($in['new'] ?? ''));
        case 'delete':
            return f_delete(f_norm((string)($in['dir'] ?? '')) . '/' . (string)($in['target'] ?? ''));
        case 'upload':
            return f_upload((string)($in['dir'] ?? ''), $_FILES['uploadfile'] ?? []);
        default:
            return ['ok' => false, 'msg' => '未知操作：' . $action];
    }
}
