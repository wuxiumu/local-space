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
$siteUrl = 'http://' . $ip . '/';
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
  .url-line { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 10px; }
  .url-line a.url { color: #1d6fc4; font-weight: 700; font-size: 16px; word-break: break-all; text-decoration: none; }
  .url-line a.url:hover { text-decoration: underline; }
  .mini {
    padding: 4px 10px; font-size: 12px; border-radius: 6px; cursor: pointer;
    border: 1px solid #d8e0ea; background: #fff; color: #334155;
  }
  .mini:hover { background: #eef2f7; }
  .mini:active { transform: translateY(1px); }
  .toast {
    position: fixed; left: 50%; bottom: 32px; transform: translateX(-50%);
    background: #1f2933; color: #fff; padding: 9px 18px; border-radius: 999px;
    font-size: 13px; opacity: 0; pointer-events: none; transition: opacity .25s;
  }
  .toast.show { opacity: .95; }
  .qr-box {
    display: none; margin: 12px 0 4px; padding: 14px; background: #fff;
    border: 1px solid #d8e0ea; border-radius: 10px; text-align: center;
  }
  .qr-box canvas, .qr-box img { display: inline-block; }
  .qr-box .cap { margin-top: 8px; color: #5b6b7b; font-size: 12px; word-break: break-all; }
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
    <div class="url-line">
      <span>当前访问地址：</span>
      <a class="url" id="siteUrl" href="<?= htmlspecialchars($siteUrl) ?>"><?= htmlspecialchars($siteUrl) ?></a>
    </div>
    <div class="url-line">
      <button class="mini" id="btnCopy" type="button">📋 复制</button>
      <button class="mini" id="btnShare" type="button">📤 分享</button>
      <button class="mini" id="btnQr" type="button">🔳 二维码</button>
    </div>
    <div class="qr-box" id="qrBox">
      <div id="qrcode"></div>
      <div class="cap" id="qrCap"><?= htmlspecialchars($siteUrl) ?></div>
    </div>
  </div>

  <a class="btn" href="/files.php">打开文件管理（CRUD） →</a>

  <footer>
    SMB 文件共享：smb://<?= htmlspecialchars($ip) ?>/Sites &nbsp;·&nbsp; 配置说明见 README.md
  </footer>
</div>

<div class="toast" id="toast"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
  var SITE_URL = document.getElementById('siteUrl').textContent.trim();
  var toast = document.getElementById('toast');
  var toastTimer = null;

  function showToast(msg) {
    toast.textContent = msg;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toast.classList.remove('show'); }, 1800);
  }

  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext !== false) {
      navigator.clipboard.writeText(text).then(
        function () { showToast('已复制：' + text); },
        function () { fallbackCopy(text); }
      );
    } else {
      fallbackCopy(text);
    }
  }

  function fallbackCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try {
      document.execCommand('copy');
      showToast('已复制：' + text);
    } catch (e) {
      showToast('复制失败，请手动选择');
    }
    document.body.removeChild(ta);
  }

  document.getElementById('btnCopy').addEventListener('click', function () {
    copyText(SITE_URL);
  });

  document.getElementById('btnShare').addEventListener('click', function () {
    if (navigator.share) {
      navigator.share({ title: document.title, url: SITE_URL }).catch(function () {});
    } else {
      copyText(SITE_URL);
      showToast('此设备不支持系统分享，已改为复制链接');
    }
  });

  var qrReady = false;
  document.getElementById('btnQr').addEventListener('click', function () {
    var box = document.getElementById('qrBox');
    if (box.style.display === 'block') {
      box.style.display = 'none';
      return;
    }
    if (!qrReady) {
      if (typeof QRCode !== 'function') {
        showToast('二维码插件加载失败（CDN 不可用）');
        return;
      }
      new QRCode(document.getElementById('qrcode'), {
        text: SITE_URL,
        width: 160,
        height: 160,
        colorDark: '#1f2933',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.M
      });
      qrReady = true;
    }
    box.style.display = 'block';
  });
})();
</script>
</body>
</html>
