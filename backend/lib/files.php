<?php
// 文件模块：所有操作仅限 STORAGE_DIR 内；返回统一结构 ['ok'=>bool,'msg'=>string,...]

function f_norm(string $p): string {
    $p = str_replace('\\', '/', $p);
    $out = [];
    foreach (explode('/', $p) as $part) {
        if ($part === '' || $part === '.') continue;
        if ($part === '..') { array_pop($out); continue; }
        $out[] = $part;
    }
    return implode('/', $out);
}

function f_path(string $rel): string {
    return STORAGE_DIR . '/' . f_norm($rel);
}

function f_existing(string $rel) {
    $rp = realpath(f_path($rel));
    if ($rp === false) return false;
    if ($rp !== STORAGE_DIR && strpos($rp, STORAGE_DIR . DIRECTORY_SEPARATOR) !== 0) return false;
    return $rp;
}

function f_is_text(string $name): bool {
    return (bool)preg_match('/\.(txt|md|markdown|php|html?|css|js|json|xml|csv|log|ya?ml|ini|conf|sh|py|rb)$/i', $name);
}

function f_human(int $n): string {
    $u = ['B','KB','MB','GB','TB'];
    $i = 0;
    while ($n >= 1024 && $i < count($u) - 1) { $n /= 1024; $i++; }
    return sprintf('%.1f %s', $n, $u[$i]);
}

function f_list(string $dir): array {
    $abs = $dir === '' ? STORAGE_DIR : f_existing($dir);
    if (!$abs || !is_dir($abs)) return ['ok' => false, 'msg' => '目录不存在'];
    $items = [];
    foreach (scandir($abs) as $e) {
        if ($e === '.' || $e === '..') continue;
        if ($e[0] === '.') continue; // 隐藏点文件/点目录（如 .chunks）
        $p = $abs . '/' . $e;
        $items[] = [
            'name'    => $e,
            'is_dir'  => is_dir($p),
            'size'    => is_dir($p) ? '' : f_human((int)filesize($p)),
            'mtime'   => date('Y-m-d H:i', (int)filemtime($p)),
            'is_text' => f_is_text($e),
        ];
    }
    usort($items, function ($a, $b) {
        if ($a['is_dir'] !== $b['is_dir']) return $a['is_dir'] ? -1 : 1;
        return strcasecmp($a['name'], $b['name']);
    });
    return ['ok' => true, 'dir' => f_norm($dir), 'items' => $items];
}

function f_read(string $rel): array {
    $path = f_existing($rel);
    if (!$path || !is_file($path)) return ['ok' => false, 'msg' => '文件不存在'];
    if (!f_is_text(basename($path))) return ['ok' => false, 'msg' => '二进制文件不支持在线读取，请下载'];
    return ['ok' => true, 'name' => basename($path), 'content' => (string)file_get_contents($path)];
}

function f_save(string $rel, string $content): array {
    $path = f_existing($rel);
    if (!$path || !is_file($path)) return ['ok' => false, 'msg' => '文件不存在'];
    if (!is_writable($path)) return ['ok' => false, 'msg' => '文件不可写'];
    file_put_contents($path, $content);
    return ['ok' => true, 'msg' => '已保存：' . basename($path)];
}

function f_create(string $dir, string $kind, string $name, string $content = ''): array {
    $name = f_norm($name);
    if ($name === '') return ['ok' => false, 'msg' => '名称不能为空'];
    $target = f_path($dir . '/' . $name);
    if (file_exists($target)) return ['ok' => false, 'msg' => '同名文件/目录已存在'];
    if ($kind === 'folder') {
        mkdir($target, 0777, true);
        return ['ok' => true, 'msg' => '已创建目录：' . $name];
    }
    file_put_contents($target, $content);
    return ['ok' => true, 'msg' => '已创建文件：' . $name];
}

function f_rename(string $dir, string $old, string $new): array {
    $oldPath = f_existing($dir . '/' . $old);
    $newName = f_norm($new);
    if (!$oldPath || $newName === '') return ['ok' => false, 'msg' => '重命名参数错误'];
    $newPath = f_path($dir . '/' . $newName);
    if (file_exists($newPath)) return ['ok' => false, 'msg' => '目标名称已存在'];
    if (!rename($oldPath, $newPath)) return ['ok' => false, 'msg' => '重命名失败'];
    return ['ok' => true, 'msg' => '已重命名为：' . $newName];
}

function f_delete(string $rel): array {
    $path = f_existing($rel);
    if (!$path || $path === STORAGE_DIR) return ['ok' => false, 'msg' => '删除失败'];
    $fn = function ($p) use (&$fn) {
        if (is_dir($p) && !is_link($p)) {
            foreach (scandir($p) as $i) {
                if ($i === '.' || $i === '..') continue;
                $fn($p . '/' . $i);
            }
            return rmdir($p);
        }
        return unlink($p);
    };
    if (!$fn($path)) return ['ok' => false, 'msg' => '删除失败'];
    return ['ok' => true, 'msg' => '已删除：' . basename($path)];
}

function f_upload(string $dir, array $fileInfo): array {
    if (empty($fileInfo['tmp_name']) || ($fileInfo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'msg' => '没有选择文件或上传出错'];
    }
    $name = f_norm(basename($fileInfo['name']));
    if ($name === '') return ['ok' => false, 'msg' => '文件名无效'];
    $target = f_path($dir . '/' . $name);
    if (!move_uploaded_file($fileInfo['tmp_name'], $target)) return ['ok' => false, 'msg' => '上传失败'];
    return ['ok' => true, 'msg' => '已上传：' . $name];
}

function f_stream_download(string $rel): void {
    $path = f_existing($rel);
    if (!$path || !is_file($path)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo '404 Not Found';
        exit;
    }
    $name = basename($path);
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . rawurlencode($name) . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}
