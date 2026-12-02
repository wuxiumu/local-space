<?php
// 原型站静态资源输出：调用方先用 proto_resolve() 保证文件在允许的目录内，这里只管类型与响应头

/** 扩展名白名单 → MIME；不在名单里（php / html 等）返回 null */
function proto_mime(string $ext): ?string {
    return match ($ext) {
        'jpg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'css' => 'text/css; charset=utf-8',
        'js', 'mjs' => 'text/javascript; charset=utf-8',
        'json', 'map' => 'application/json; charset=utf-8',
        'txt', 'md' => 'text/plain; charset=utf-8',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'mp4' => 'video/mp4',
        'mp3' => 'audio/mpeg',
        'pdf' => 'application/pdf',
        default => null,
    };
}

/** 输出静态文件（原型阶段只有图片 / css / js，不做 Range） */
function proto_serve_static(string $file, int $maxAge = 3600): void {
    $mime = proto_mime(strtolower(pathinfo($file, PATHINFO_EXTENSION))) ?? throw new ProtoError('不支持的文件类型', 404);
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($file));
    header('Cache-Control: public, max-age=' . $maxAge);
    header('X-Content-Type-Options: nosniff');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') readfile($file);
    exit;
}

/** /p/<id>/data/<name>.json：数据文件原样返回（不包 ok 字段，保持数据结构） */
function proto_serve_data(array $site, string $name): void {
    if (!preg_match('#^[^/\\\\]+\.json$#', $name)) throw new ProtoError('数据文件不存在', 404);
    header('X-Content-Type-Options: nosniff');
    json_out(proto_data($site, substr($name, 0, -5)));
}
