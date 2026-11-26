#!/bin/bash
# 把 /Users/mac/Sites 配置为局域网 SMB 共享（访客免密，可读写）
# 用法：在「终端」里执行  sh ~/Sites/setup_share.sh
# 需要输入本机开机密码（sudo）

set -euo pipefail

SHARE_PATH="/Users/mac/Sites"
SHARE_NAME="Sites"
SMB_PLIST="/Library/Preferences/SystemConfiguration/com.apple.smb.server"

echo "== 1/4 允许 SMB 访客访问 =="
sudo defaults write "$SMB_PLIST" AllowGuestAccess -bool true

echo "== 2/4 清理同名旧共享（如有）=="
if sharing -l | grep -q "name:[[:space:]]*${SHARE_NAME}$"; then
  sudo sharing -r "$SHARE_NAME"
fi

echo "== 3/4 添加共享 ${SHARE_NAME} -> ${SHARE_PATH} =="
# -s 001 : 只启用 SMB
# -g 001 : 允许访客
# -R 1   : 如需只读，取消下面这一行的注释
sudo sharing -a "$SHARE_PATH" -S "$SHARE_NAME" -s 001 -g 001
# sudo sharing -a "$SHARE_PATH" -S "$SHARE_NAME" -s 001 -g 001 -R 1

echo "== 4/4 输出结果 =="
echo
echo "---- 共享状态 ----"
sharing -l
echo
echo "AllowGuestAccess = $(defaults read "$SMB_PLIST" AllowGuestAccess 2>/dev/null)"

IP="$(ipconfig getifaddr en0 2>/dev/null || ipconfig getifaddr en1 2>/dev/null || true)"
if [ -n "$IP" ]; then
  echo
  echo "---- 其他设备访问地址 ----"
  echo "Mac     : smb://${IP}/${SHARE_NAME}"
  echo "Windows : \\\\${IP}\\${SHARE_NAME}"
else
  echo
  echo "未自动获取到 IP，请手动执行：ipconfig getifaddr en0"
fi

echo
echo "完成。若 Windows 提示『不安全来宾访问』，见 README.md 的排错部分。"
