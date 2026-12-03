#!/usr/bin/env bash
# 一键创建标准首页插件包：bash scripts/new_plugin.sh <plugin-id> "<显示名称>" [slot]
set -euo pipefail

ID="${1:-}"
NAME="${2:-$ID}"
SLOT="${3:-main}"

if [[ -z "$ID" ]]; then
  echo "用法: bash scripts/new_plugin.sh <plugin-id> \"<插件名称>\" [nav-extra|dashboard|main|footer-top]"
  exit 1
fi

if [[ ! "$ID" =~ ^[a-z0-9][a-z0-9-]{0,63}$ ]]; then
  echo "错误: plugin-id 仅支持小写字母、数字和连字符（例: my-widget）"
  exit 1
fi

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DIR="$ROOT/plugins/$ID"
if [[ -e "$DIR" ]]; then
  echo "错误: 插件目录已存在：$DIR"
  exit 1
fi

mkdir -p "$DIR"

cat > "$DIR/plugin.json" <<JSON
{
  "id": "$ID",
  "name": "$NAME",
  "version": "1.0.0",
  "slot": "$SLOT",
  "order": 50,
  "enabled": true,
  "author": "Community",
  "description": "自定义首页插件：$NAME",
  "ai_hint": "位置：plugins/$ID/。修改界面编辑 view.html / style.css，修改前端交互编辑 script.js，修改后端接口编辑 api.php。",
  "files": {
    "view": "view.html",
    "style": "style.css",
    "script": "script.js",
    "api": "api.php",
    "readme": "README.md"
  },
  "config": {
    "heading": "$NAME"
  }
}
JSON

cat > "$DIR/README.md" <<MD
# $NAME (\`$ID\`)

- **插件目录**：\`plugins/$ID/\`
- **默认插槽**：\`$SLOT\`

## 文件说明

- \`plugin.json\`：插件元数据、插槽、权重与配置项
- \`view.html\`：插件纯 HTML 视图
- \`style.css\`：插件样式（建议统一前缀防止污染全局）
- \`script.js\`：通过 \`window.SpaceHost.registerPlugin('$ID', { mount(ctx) {} })\` 注册逻辑
- \`api.php\`：可选 PHP JSON 接口（经 \`/api/plugin.php?action=call&id=$ID&op=...\` 调用）

## 给 AI 的修改指令示例

> 请只修改 \`plugins/$ID/\` 目录下的代码，为该插件增加……
MD

cat > "$DIR/view.html" <<HTML
<section class="plg-${ID}">
  <div class="plg-${ID}-head">
    <h3 data-el="heading">$NAME</h3>
    <span class="plg-${ID}-tag">plugins/$ID/</span>
  </div>
  <p data-el="body">插件已成功挂载到插槽 <code>$SLOT</code>，你可以前往后台在线编辑或让 AI 直接修改本目录。</p>
</section>
HTML

cat > "$DIR/style.css" <<CSS
.plg-${ID} {
  margin-top: 20px;
  padding: 18px 20px;
  border-radius: 16px;
  background: #fff;
  border: 1px solid #e2e8f0;
}
.plg-${ID}-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 8px;
}
.plg-${ID}-head h3 { margin: 0; font-size: 16px; }
.plg-${ID}-tag {
  font-size: 11px;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  background: #eff6ff;
  color: #1d6fc4;
  padding: 2px 8px;
  border-radius: 6px;
}
CSS

cat > "$DIR/script.js" <<JS
(function () {
  window.SpaceHost.registerPlugin('$ID', {
    async mount(ctx) {
      const { root, config } = ctx;
      const heading = root.querySelector('[data-el="heading"]');
      if (config.heading && heading) heading.textContent = config.heading;
      try {
        const res = await window.API.pluginCall('$ID', 'ping');
        const body = root.querySelector('[data-el="body"]');
        if (res && res.ok && body && res.msg) {
          body.textContent = res.msg;
        }
      } catch (_) {}
    },
  });
})();
JS

cat > "$DIR/api.php" <<'PHP'
<?php
// 插件专属 PHP 接口（必须 return 数组或函数，禁止直接 echo）
return static function (string $op, array $params, array $plugin): array {
    return [
        'ok' => true,
        'plugin' => $plugin['id'],
        'op' => $op,
        'msg' => '插件后端接口已连通（' . date('H:i:s') . '）',
    ];
};
PHP

echo "已创建插件包：plugins/$ID/"
echo "刷新首页即可看到效果，或打开 /admin.html 管理、编辑与下载 ZIP。"
