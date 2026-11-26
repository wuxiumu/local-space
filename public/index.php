<?php
require __DIR__ . '/_guard.php';
// 自动获取当前局域网 IP：优先 Wi-Fi(en0)，其次有线(en1/en2)，最后回退主机名解析
function lan_ip() {
    $ip = trim((string)@shell_exec('/usr/sbin/ipconfig getifaddr en0 2>/dev/null'));
    if ($ip === '') $ip = trim((string)@shell_exec('/usr/sbin/ipconfig getifaddr en1 2>/dev/null'));
    if ($ip === '') $ip = trim((string)@shell_exec('/usr/sbin/ipconfig getifaddr en2 2>/dev/null'));
    if ($ip === '') $ip = getHostByName(getHostName());
    return ($ip && $ip !== '127.0.0.1') ? $ip : '127.0.0.1';
}
$ip = lan_ip();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>艾瑞克·吴的麦克电脑空间</title>
<style>
  :root { color-scheme: light; }
  * { box-sizing: border-box; }
  body {
    margin: 0; min-height: 100vh;
    font-family: -apple-system, BlinkMacSystemFont, "PingFang SC", "Microsoft YaHei", sans-serif;
    background: #f5f7fa; color: #1f2933;
    display: flex; align-items: center; justify-content: center;
  }
  .card {
    background: #fff; border: 1px solid #e3e8ef; border-radius: 16px;
    box-shadow: 0 8px 30px rgba(31,41,51,.08);
    max-width: 680px; width: calc(100% - 32px); padding: 40px;
  }
  h1 { margin: 0 0 12px; font-size: 28px; letter-spacing: .5px; }
  .sub { color: #5b6b7b; font-size: 15px; line-height: 1.8; }
  .badge {
    display: inline-block; margin-bottom: 18px; padding: 5px 12px;
    background: #e8f3ff; color: #1d6fc4; border-radius: 999px;
    font-size: 13px; font-weight: 600;
  }
  .info {
    margin: 24px 0; padding: 16px 18px; border-radius: 10px;
    background: #f8fafc; border: 1px solid #e3e8ef; font-size: 14px;
  }
  .info b { color: #1d6fc4; }
  a.btn {
    display: inline-block; margin-top: 8px; padding: 12px 22px;
    background: #1d6fc4; color: #fff; text-decoration: none;
    border-radius: 8px; font-weight: 600;
  }
  a.btn:hover { background: #155a9e; }
  code { background: #eef2f7; padding: 2px 6px; border-radius: 4px; }
  footer { margin-top: 28px; color: #94a3b8; font-size: 12px; }
</style>
</head>
<body>
<div class="card">
  <span class="badge">局域网服务 · 端口 80</span>
  <h1>这是艾瑞克·吴的麦克电脑空间</h1>
  <p class="sub">
    支持内部网络网站浏览，支持文件的 CRUD（创建、读取、更新、删除）。<br>
    同一个 Wi-Fi / 局域网内的 Mac 和 Windows 设备都可以直接访问。
  </p>

  <div class="info">
    当前访问地址：<b>http://<?= htmlspecialchars($ip) ?>/</b><br>
    Mac 局域网地址：<b>http://<?= htmlspecialchars($ip) ?>/</b><br>
    Windows 局域网地址：<b>http://<?= htmlspecialchars($ip) ?>/</b>
  </div>

  <a class="btn" href="/files.php">打开文件管理（CRUD） →</a>

  <footer>
    SMB 文件共享：smb://<?= htmlspecialchars($ip) ?>/Sites &nbsp;·&nbsp; 配置说明见 README.md
  </footer>
</div>
</body>
</html>
