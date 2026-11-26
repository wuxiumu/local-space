<?php
require __DIR__ . '/_guard.php';
// 简易局域网文件管理器（CRUD）
// 数据根目录：/Users/mac/Sites/storage —— 位于 web 根之外，不能被浏览器直接下载

$BASE_DIR = dirname(__DIR__) . '/storage';
if (!is_dir($BASE_DIR)) { mkdir($BASE_DIR, 0777, true); }
$BASE = realpath($BASE_DIR);

function norm($p) {
    $p = str_replace('\\', '/', (string)$p);
    $out = [];
    foreach (explode('/', $p) as $part) {
        if ($part === '' || $part === '.') continue;
        if ($part === '..') { array_pop($out); continue; }
        $out[] = $part;
    }
    return implode('/', $out);
}
function ap($rel) { global $BASE; return $BASE . '/' . norm($rel); }
function ex($rel) {
    global $BASE;
    $p = ap($rel); $rp = realpath($p);
    if ($rp === false) return false;
    if ($rp !== $BASE && strpos($rp, $BASE . DIRECTORY_SEPARATOR) !== 0) return false;
    return $rp;
}
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function go($dir = '') { header('Location: files.php?dir=' . rawurlencode(norm($dir))); exit; }
function rdel($path) {
    if (is_dir($path) && !is_link($path)) {
        foreach (scandir($path) as $i) {
            if ($i === '.' || $i === '..') continue;
            rdel($path . '/' . $i);
        }
        return rmdir($path);
    }
    return unlink($path);
}
function is_text($name) {
    return (bool)preg_match('/\.(txt|md|markdown|php|html?|css|js|json|xml|csv|log|ya?ml|ini|conf|sh|py|rb)$/i', $name);
}
function human($n) {
    $u = ['B','KB','MB','GB','TB'];
    $i = 0;
    while ($n >= 1024 && $i < count($u)-1) { $n /= 1024; $i++; }
    return sprintf('%.1f %s', $n, $u[$i]);
}

$dir = norm($_REQUEST['dir'] ?? '');
$action = $_REQUEST['action'] ?? 'list';
$msg = '';

switch ($action) {
    case 'download':
    case 'view': {
        $f = ex($dir . '/' . ($_GET['file'] ?? ''));
        if ($f && is_file($f)) {
            $name = basename($f);
            if ($action === 'download' || !is_text($name)) {
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . rawurlencode($name) . '"');
                header('Content-Length: ' . filesize($f));
                readfile($f);
            } else {
                header('Content-Type: text/plain; charset=utf-8');
                echo file_get_contents($f);
            }
            exit;
        }
        $msg = '文件不存在'; break;
    }
    case 'save': {
        $rel = norm($dir . '/' . ($_POST['file'] ?? ''));
        $f = ex($rel);
        if ($f && is_file($f) && is_writable($f)) {
            file_put_contents($f, $_POST['content'] ?? '');
            $msg = '已保存：' . basename($f);
        } else { $msg = '保存失败：文件不可写或不存在'; }
        break;
    }
    case 'create': {
        $name = norm($_POST['name'] ?? '');
        if ($name === '') { $msg = '名称不能为空'; break; }
        $target = ap($dir . '/' . $name);
        if (file_exists($target)) { $msg = '同名文件/目录已存在'; break; }
        if (($_POST['kind'] ?? 'file') === 'folder') {
            mkdir($target, 0777, true); $msg = '已创建目录：' . $name;
        } else {
            file_put_contents($target, $_POST['content'] ?? ''); $msg = '已创建文件：' . $name;
        }
        break;
    }
    case 'upload': {
        if (!empty($_FILES['uploadfile']['tmp_name']) && $_FILES['uploadfile']['error'] === UPLOAD_ERR_OK) {
            $name = norm(basename($_FILES['uploadfile']['name']));
            $target = ap($dir . '/' . $name);
            if (move_uploaded_file($_FILES['uploadfile']['tmp_name'], $target)) {
                $msg = '已上传：' . $name;
            } else { $msg = '上传失败'; }
        } else { $msg = '没有选择文件或上传出错'; }
        break;
    }
    case 'rename': {
        $old = ex($dir . '/' . ($_POST['old'] ?? ''));
        $newName = norm($_POST['new'] ?? '');
        if (!$old || $newName === '') { $msg = '重命名参数错误'; break; }
        $new = ap($dir . '/' . $newName);
        if (file_exists($new)) { $msg = '目标名称已存在'; break; }
        if (rename($old, $new)) { $msg = '已重命名为：' . $newName; }
        else { $msg = '重命名失败'; }
        break;
    }
    case 'delete': {
        $t = ex($dir . '/' . ($_POST['target'] ?? ''));
        if ($t && $t !== $BASE && rdel($t)) { $msg = '已删除'; }
        else { $msg = '删除失败'; }
        break;
    }
}

// 编辑页面
if ($action === 'edit') {
    $f = ex($dir . '/' . ($_GET['file'] ?? ''));
    if ($f && is_file($f)) {
        $content = is_text(basename($f)) ? file_get_contents($f) : '';
        ?><!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8">
<title>编辑 · <?= h(basename($f)) ?></title>
<style>body{font-family:-apple-system,"PingFang SC",sans-serif;background:#f5f7fa;color:#1f2933;padding:24px;max-width:900px;margin:auto}
a{color:#1d6fc4;text-decoration:none}textarea{width:100%;height:60vh;padding:14px;border:1px solid #d8e0ea;border-radius:8px;font:14px/1.6 ui-monospace,monospace;resize:vertical}
button{padding:10px 20px;background:#1d6fc4;color:#fff;border:0;border-radius:8px;cursor:pointer;font-weight:600}</style></head><body>
<p><a href="?dir=<?= rawurlencode($dir) ?>">← 返回文件列表</a></p>
<h2>编辑：<?= h(basename($f)) ?></h2>
<form method="post">
<input type="hidden" name="action" value="save">
<input type="hidden" name="dir" value="<?= h($dir) ?>">
<input type="hidden" name="file" value="<?= h(basename($f)) ?>">
<textarea name="content"><?= h($content) ?></textarea>
<p><button type="submit">保存</button></p>
</form></body></html><?php
        exit;
    }
    $msg = '文件不存在或为二进制文件，无法在线编辑';
}

$here = $dir === '' ? $BASE : ex($dir);
if (!$here || !is_dir($here)) { $dir = ''; $here = $BASE; }
$entries = scandir($here);
$crumbs = [];
$acc = '';
foreach (explode('/', $dir) as $part) {
    if ($part === '') continue;
    $acc = $acc === '' ? $part : $acc . '/' . $part;
    $crumbs[] = [$acc, $part];
}
?>
<!DOCTYPE html>
<html lang="zh-CN"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>文件管理 · 艾瑞克·吴的麦克电脑空间</title>
<style>
:root{color-scheme:light}
body{font-family:-apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei",sans-serif;background:#f5f7fa;color:#1f2933;margin:0;padding:28px}
.wrap{max-width:1000px;margin:auto;background:#fff;border:1px solid #e3e8ef;border-radius:14px;padding:26px;box-shadow:0 8px 30px rgba(31,41,51,.06)}
h1{font-size:22px;margin:0 0 6px}a{color:#1d6fc4;text-decoration:none}.crumb{color:#5b6b7b;font-size:14px;margin-bottom:18px}
.msg{background:#e8f7ee;border:1px solid #bfe6cf;color:#1b7a43;padding:10px 14px;border-radius:8px;margin-bottom:14px}
.panel{display:flex;flex-wrap:wrap;gap:14px;background:#f8fafc;border:1px solid #e3e8ef;border-radius:10px;padding:16px;margin-bottom:20px}
.panel form{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
input,select{padding:8px 10px;border:1px solid #d8e0ea;border-radius:6px;font-size:14px;background:#fff;color:#1f2933}
button{padding:8px 14px;background:#1d6fc4;color:#fff;border:0;border-radius:6px;cursor:pointer;font-size:14px}
button.danger{background:#d64545}button.ghost{background:#eef2f7;color:#334155}
table{width:100%;border-collapse:collapse;font-size:14px}th,td{text-align:left;padding:10px 8px;border-bottom:1px solid #eef2f7}
th{color:#5b6b7b;font-weight:600}.name{font-weight:600}.act form{display:inline;margin-right:6px}
.empty{padding:30px;text-align:center;color:#94a3b8}
</style></head><body><div class="wrap">
<h1>文件管理 <span style="font-size:13px;color:#94a3b8;font-weight:400">storage/</span></h1>
<div class="crumb"><a href="/">← 首页</a> / <a href="?dir=">data</a><?php foreach ($crumbs as $c): ?> / <a href="?dir=<?= rawurlencode($c[0]) ?>"><?= h($c[1]) ?></a><?php endforeach; ?></div>

<?php if ($msg !== ''): ?><div class="msg"><?= h($msg) ?></div><?php endif; ?>

<div class="panel">
  <form method="post"><input type="hidden" name="action" value="create"><input type="hidden" name="dir" value="<?= h($dir) ?>">
    <select name="kind"><option value="file">文件</option><option value="folder">目录</option></select>
    <input name="name" placeholder="新名称" required><button type="submit">新建</button>
  </form>
  <form method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="upload"><input type="hidden" name="dir" value="<?= h($dir) ?>">
    <input type="file" name="uploadfile" required><button type="submit">上传</button>
  </form>
</div>

<table><thead><tr><th>名称</th><th>大小</th><th>修改时间</th><th>操作</th></tr></thead><tbody>
<?php
if ($dir !== ''): ?>
<tr><td colspan="4"><a href="?dir=<?= rawurlencode(implode('/', array_slice(explode('/', $dir), 0, -1))) ?>">↑ 上级目录</a></td></tr>
<?php endif;
$n = 0;
usort($entries, function($a,$b) use ($here) {
    $da = is_dir($here.'/'.$a); $db = is_dir($here.'/'.$b);
    if ($da !== $db) return $da ? -1 : 1;
    return strcasecmp($a,$b);
});
foreach ($entries as $e) {
    if ($e === '.' || $e === '..') continue;
    $p = $here . '/' . $e;
    $rel = $dir === '' ? $e : $dir . '/' . $e;
    $isDir = is_dir($p);
    $n++;
    echo '<tr>';
    echo '<td class="name">' . ($isDir
        ? '📁 <a href="?dir=' . rawurlencode($rel) . '">' . h($e) . '</a>'
        : '📄 <a href="?action=view&dir=' . rawurlencode($dir) . '&file=' . rawurlencode($e) . '">' . h($e) . '</a>') . '</td>';
    echo '<td>' . ($isDir ? '—' : human(filesize($p))) . '</td>';
    echo '<td>' . date('Y-m-d H:i', filemtime($p)) . '</td>';
    echo '<td class="act">';
    if (!$isDir) {
        echo '<a href="?action=edit&dir=' . rawurlencode($dir) . '&file=' . rawurlencode($e) . '">编辑</a> · ';
        echo '<a href="?action=download&dir=' . rawurlencode($dir) . '&file=' . rawurlencode($e) . '">下载</a> · ';
    }
    echo '<form method="post"><input type="hidden" name="action" value="rename"><input type="hidden" name="dir" value="' . h($dir) . '"><input type="hidden" name="old" value="' . h($e) . '"><input name="new" value="' . h($e) . '" size="14"><button type="submit">重命名</button></form>';
    echo '<form method="post" onsubmit="return confirm(\'确定删除 ' . h($e) . ' 吗？\')"><input type="hidden" name="action" value="delete"><input type="hidden" name="dir" value="' . h($dir) . '"><input type="hidden" name="target" value="' . h($e) . '"><button class="danger" type="submit">删除</button></form>';
    echo '</td></tr>';
}
if ($n === 0) echo '<tr><td colspan="4" class="empty">目录为空，用上方表单新建文件或上传</td></tr>';
?>
</tbody></table>
</div></body></html>
