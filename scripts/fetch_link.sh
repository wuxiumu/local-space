#!/bin/bash
# 外部链接内容接入的统一步骤（对应 AI.md「外部链接内容接入」规则，不要绕开）。
# 把 x.com / twitter.com 的推文或 X 长文，固定走同一套通道抓成结构化文件，
# 保证任何会话拿到同一条链接，产出一致，不再随机。
#
# 用法: bash scripts/fetch_link.sh <链接> [输出目录]     # 输出目录默认 ./data/raw
# 产出:
#   <out>/tweet.json    接口原始响应（fxtwitter 优先：含长文全文/作者/数据快照/图片）
#   <out>/article.md    正文提取：元信息头 + 按原文顺序的段落/标题/代码块/图片链接
# 通道顺序（固定，不许换）:
#   1) api.fxtwitter.com  最多试 3 次（响应偶发截断，必须校验为完整 JSON 才算成功）
#   2) api.vxtwitter.com  备用（只有摘要，没有长文全文，会明确标注降级）
#   3) 两通道都失败才允许退回 browser-use 直接开原链接
set -e

URL="${1:-}"
OUT="${2:-data/raw}"

if [ -z "$URL" ]; then
  echo "用法: bash scripts/fetch_link.sh <x.com 链接> [输出目录]" >&2
  exit 2
fi

# 取 status / article 链接末尾的数字 id
ID="$(printf '%s' "$URL" | sed -nE 's~.*/(status(es)?|article)/([0-9]{5,}).*~\3~p')"
if [ -z "$ID" ]; then
  echo "无法从链接里解析出数字 id（需要 x.com/<user>/status/<id> 或 x.com/i/article/<id>）: $URL" >&2
  exit 2
fi

mkdir -p "$OUT"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

fetch_try() { # $1=api host  $2=最大次数
  local host="$1" tries="$2" i
  for i in $(seq 1 "$tries"); do
    if curl -sL --max-time 45 "https://$host/status/$ID" -o "$TMP/$host.json" 2>/dev/null \
       && python3 -I -c "import json,sys; json.load(open(sys.argv[1]))" "$TMP/$host.json" 2>/dev/null; then
      return 0
    fi
    sleep 1
  done
  return 1
}

CHANNEL=""
if fetch_try api.fxtwitter.com 3 && grep -q '"tweet"' "$TMP/api.fxtwitter.com.json"; then
  CHANNEL="fxtwitter"
elif fetch_try api.vxtwitter.com 2; then
  CHANNEL="vxtwitter"
else
  echo "两条 API 通道都失败（id=$ID）。此时才允许用 browser-use 开 $URL 兜底。" >&2
  exit 1
fi

cp "$TMP/api.$CHANNEL.com.json" "$OUT/tweet.json"
python3 -I "$(dirname "$0")/x_extract.py" "$OUT/tweet.json" "$OUT/article.md" "$CHANNEL" "$URL"

echo "通道   : $CHANNEL"
echo "原始   : $OUT/tweet.json"
echo "提取   : $OUT/article.md"
sed -n '1,8p' "$OUT/article.md"
