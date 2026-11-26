#!/bin/bash
# 安装 PHP 内置服务器为 LaunchDaemon：
#   - 监听 0.0.0.0:80
#   - 网站根目录 /Users/mac/Sites/public
#   - 日志输出到 /Users/mac/Sites/logs
#   - RunAtLoad + KeepAlive，开机自启、崩溃自动拉起
# 用法：sudo bash scripts/install_httpd.sh
set -e

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SRC="$ROOT/config/com.ericwu.sites-httpd.plist"
DST="/Library/LaunchDaemons/com.ericwu.sites-httpd.plist"

mkdir -p "$ROOT/logs"

cp "$SRC" "$DST"
chown root:wheel "$DST"
chmod 644 "$DST"

launchctl unload "$DST" 2>/dev/null || true
launchctl load -w "$DST"

echo "已加载 com.ericwu.sites-httpd"
launchctl list | grep -E 'com\.ericwu\.sites-httpd' || true

# 自动探测局域网 IP（Wi-Fi 优先）
IP="$(/usr/sbin/ipconfig getifaddr en0 2>/dev/null || /usr/sbin/ipconfig getifaddr en1 2>/dev/null || /usr/sbin/ipconfig getifaddr en2 2>/dev/null || true)"
if [ -n "$IP" ]; then
  echo
  echo "---- 局域网访问地址（自动获取）----"
  echo "网站首页 : http://${IP}/"
  echo "文件管理 : http://${IP}/files.php"
  echo "SMB 共享 : smb://${IP}/Sites"
else
  echo
  echo "未自动获取到局域网 IP，请手动执行: /usr/sbin/ipconfig getifaddr en0"
fi
