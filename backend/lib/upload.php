<?php
// 分块上传模块（配合 Resumable.js）：chunk 保存 / 探测 / 合并
// 分块临时目录：storage/.chunks/<identifier>/（Finder 列表会隐藏点开头目录）

function up_id(string $raw): string {
    $id = preg_replace('/[^A-Za-z0-9_\-.]/', '_', (string)$raw);
    return ($id !== '' && $id !== '.') ? $id : 'upload';
}

function up_chunks_dir(string $id): string {
    $dir = STORAGE_DIR . '/.chunks/' . $id;
    if (!is_dir($dir)) { mkdir($dir, 0777, true); }
    return $dir;
}

function up_chunk_file(string $id, int $chunkNumber): string {
    return STORAGE_DIR . '/.chunks/' . $id . '/' . max(1, $chunkNumber) . '.part';
}

function up_save_chunk(array $fileInfo, string $id, int $chunkNumber): bool {
    if (empty($fileInfo['tmp_name']) || ($fileInfo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return false;
    up_chunks_dir($id); // 确保 storage/.chunks/<id> 存在
    return (bool)move_uploaded_file($fileInfo['tmp_name'], up_chunk_file($id, $chunkNumber));
}

function up_chunk_exists(string $id, int $chunkNumber): bool {
    return is_file(up_chunk_file($id, $chunkNumber));
}

function up_merge(string $id, string $dir, string $name): array {
    $chunksDir = STORAGE_DIR . '/.chunks/' . $id;
    if (!is_dir($chunksDir)) return ['ok' => false, 'msg' => '没有可合并的分块'];
    $parts = glob($chunksDir . '/*.part');
    if (!$parts) return ['ok' => false, 'msg' => '没有可合并的分块'];
    sort($parts, SORT_NATURAL);

    $targetDirAbs = $dir === '' ? STORAGE_DIR : f_existing($dir);
    if (!$targetDirAbs || !is_dir($targetDirAbs)) return ['ok' => false, 'msg' => '目标目录不存在'];
    $name = f_norm($name);
    if ($name === '' || $name === '.' || $name === '..') return ['ok' => false, 'msg' => '文件名无效'];

    $target = $targetDirAbs . '/' . $name;
    $fp = fopen($target, 'wb');
    if (!$fp) return ['ok' => false, 'msg' => '无法写入目标文件'];
    foreach ($parts as $p) {
        $in = fopen($p, 'rb');
        if (!$in) { fclose($fp); return ['ok' => false, 'msg' => '读取分块失败']; }
        while (!feof($in)) { fwrite($fp, (string)fread($in, 1024 * 512)); }
        fclose($in);
    }
    fclose($fp);

    foreach ($parts as $p) { @unlink($p); }
    @rmdir($chunksDir);
    return ['ok' => true, 'msg' => '已上传：' . $name . '（' . f_human((int)filesize($target)) . '）'];
}
