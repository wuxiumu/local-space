#!/bin/bash
# 新建一个原型站点包：把 sites/_template 复制为 sites/<id>，替换占位符，打印访问地址
# 用法：bash scripts/new_site.sh <id> ["站点标题"]
#   id 只能是小写字母、数字、连字符，例如 prompts、outfit-lab
set -e

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
ID="${1:-}"
TITLE="${2:-$ID}"

if ! [[ "$ID" =~ ^[a-z0-9][a-z0-9-]{0,63}$ ]]; then
  echo "用法: bash scripts/new_site.sh <id> [\"标题\"]   （id 只能是小写字母 / 数字 / 连字符）" >&2
  exit 1
fi
DST="$ROOT/sites/$ID"
if [ -e "$DST" ]; then
  echo "已存在：$DST" >&2
  exit 1
fi

DATE="$(date +%F)"
cp -R "$ROOT/sites/_template" "$DST"

# 标题里若有 sed 特殊字符先转义（替换模式里的 \ & |）
T_ESC="${TITLE//\\/\\\\}"; T_ESC="${T_ESC//&/\\&}"; T_ESC="${T_ESC//|/\\|}"
LC_ALL=C grep -rl '__ID__\|__TITLE__\|__DATE__' "$DST" | while read -r f; do
  sed -i '' -e "s|__ID__|$ID|g" -e "s|__TITLE__|$T_ESC|g" -e "s|__DATE__|$DATE|g" "$f"
done

IP="$(/usr/sbin/ipconfig getifaddr en0 2>/dev/null || /usr/sbin/ipconfig getifaddr en1 2>/dev/null || true)"
echo "已创建站点包：$DST"
echo "本机访问 : http://127.0.0.1/p/$ID/"
[ -n "$IP" ] && echo "局域网   : http://$IP/p/$ID/"
echo "下一步   : 改 data/content.json 换内容、assets/css/site.css 换主题；每次改动到 /p/$ID/changelog 记一笔"
