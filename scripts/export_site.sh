#!/bin/bash
# 把一个站点包导出成可独立部署的项目：dist/<id>/
#
# 布局（对 nginx / Apache / 内置服务器都开箱即用，不依赖 rewrite）：
#   index.php          入口（所有请求经它路由；被 rewrite 接管时支持 clean URL）
#   assets/            站点包 assets 的平铺副本（真实文件，服务器直接服务）
#   media/             站点包 data/media 的平铺副本
#   _static/           框架静态资源平铺副本
#   <view>.php / api.php  视图与接口跳板（universal 模式的链接形态，能执行 PHP 就能用）
#   proto/             框架内核副本（Web 上应封禁，见 .htaccess / README）
#   sites/<id>/        站点包本体（数据 / 模板 / 接口 / 迭代记录；Web 上应封禁）
#   .htaccess          Apache：封禁敏感目录 + 真实文件直出 + clean URL 兜底
#   README.md          部署说明
#
# 用法：bash scripts/export_site.sh <id>
# 想要干净链接（/changelog、/api/x）：站点包 site.json 加 "clean_urls": true 后重新导出，
# 并让服务器把所有请求 rewrite 到 index.php（Apache 用包内 .htaccess；nginx 配置见 README）。
set -e

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
ID="${1:-}"

if ! [[ "$ID" =~ ^[a-z0-9][a-z0-9-]{0,63}$ ]] || [ ! -f "$ROOT/sites/$ID/site.json" ]; then
  echo "用法: bash scripts/export_site.sh <id>   （sites/<id>/ 必须存在，先 bash scripts/new_site.sh <id>）" >&2
  exit 1
fi

OUT="$ROOT/dist/$ID"
rm -rf "$OUT"
mkdir -p "$OUT/sites"

# 站点包 + 框架内核 + 独立入口
cp -R "$ROOT/sites/$ID" "$OUT/sites/$ID"
cp -R "$ROOT/backend/proto" "$OUT/proto"
cp "$ROOT/backend/proto/standalone-index.php" "$OUT/index.php"

# 公开静态资源平铺成真实文件：nginx / 静态托管不经过 PHP 就能服务（样式 / 图片 / 框架资源）
cp -R "$ROOT/sites/$ID/assets" "$OUT/assets"
if [ -d "$ROOT/sites/$ID/data/media" ]; then
  cp -R "$ROOT/sites/$ID/data/media" "$OUT/media"
else
  mkdir -p "$OUT/media"
fi
cp -R "$ROOT/backend/proto/assets" "$OUT/_static"

# 视图跳板：站点 views/*.php（排除 layout 与入口视图）+ 框架默认的 changelog
META="$(php -r '$j = json_decode(file_get_contents($argv[1]), true); echo ($j["entry"] ?? "home") . "\n" . ($j["title"] ?? $argv[2]);' "$ROOT/sites/$ID/site.json" "$ID")"
ENTRY="$(printf '%s\n' "$META" | head -1)"
TITLE="$(printf '%s\n' "$META" | tail -n +2)"
VIEWS="$(
  {
    ls "$ROOT/sites/$ID/views/"*.php 2>/dev/null | xargs -n1 basename 2>/dev/null || true
    echo changelog.php
  } | sed 's/\.php$//' | sort -u | grep -v '^layout$' | grep -v "^$ENTRY\$" || true
)"

for V in $VIEWS; do
  cat > "$OUT/$V.php" <<PHP
<?php
// 视图跳板（universal 模式）：/$V.php 由服务器直接执行，不依赖 rewrite
define('ROOT_DIR', __DIR__);
define('PROTO_SINGLE', true);
define('PROTO_ROUTE_VIEW', '$V');
require __DIR__ . '/proto/dispatch.php';
PHP
done

cat > "$OUT/api.php" <<'PHP'
<?php
// 通用接口跳板（universal 模式）：/api.php?name=<name>，框架内部做白名单校验
define('ROOT_DIR', __DIR__);
define('PROTO_SINGLE', true);
define('PROTO_ROUTE_API', (string)($_GET['name'] ?? ''));
require __DIR__ . '/proto/dispatch.php';
PHP

cat > "$OUT/.htaccess" <<'HT'
# 独立部署（Apache）。默认 universal 模式下 assets/ media/ _static/ 与 *.php 跳板都是
# 真实文件，不依赖重写；本文件只做三件事：封禁敏感目录、真实文件直出、clean URL 兜底。
<IfModule mod_rewrite.c>
RewriteEngine On

# 站点包源码与框架内核不放行（公开资源已平铺到文档根）
RewriteRule ^(sites|proto)(/|$) - [F,L]

# 真实存在的文件 / 目录直接放行（跳板、平铺资源、index.php）
RewriteCond %{REQUEST_FILENAME} -f [OR]
RewriteCond %{REQUEST_FILENAME} -d
RewriteRule ^ - [L]

# 其余请求交给入口（支持 clean URL：/changelog、/api/x）
RewriteRule ^ index.php [L]
</IfModule>

ErrorDocument 404 "404 Not Found"
HT

cat > "$OUT/README.md" <<MD
# $TITLE — 独立部署包

由 \`scripts/export_site.sh\` 从站点包 \`sites/$ID/\` 导出，自包含，传到任何 **PHP 8.0+** 环境即可运行。
默认 **universal 模式**：nginx / Apache / 内置服务器都不需要改任何配置。

## 目录

\`\`\`
index.php            入口
assets/ media/ _static/   公开静态资源（已平铺成真实文件，服务器直接服务）
changelog.php …      视图跳板；api.php 接口跳板（?name=<接口名>）
proto/               框架内核（Web 上应封禁，见下）
sites/$ID/           站点包：site.json / data/ / views/ / api/ / assets/ / state/ / CHANGES.md
.htaccess            Apache 规则（nginx 不读它，nginx 用下文配置）
\`\`\`

## 上传注意

- **别漏掉隐藏文件 \`.htaccess\`**：FTP / 面板文件管理里要开启「显示隐藏文件」。
- nginx 不读 \`.htaccess\`：universal 模式下**不配也一切可用**；但强烈建议加两行封禁，
  避免 \`/sites/…\`（站点数据源文件）和 \`/proto/…\`（框架源码）被直接访问：

\`\`\`nginx
location ^~ /sites/ { deny all; }
location ^~ /proto/ { deny all; }
\`\`\`

## 运行方式

\`\`\`bash
# PHP 内置服务器（最快验证；两种形态都支持）
php -S 0.0.0.0:8080 index.php
\`\`\`

**Apache**：universal 模式零配置可用；开 mod_rewrite + \`AllowOverride All\` 可额外获得 clean URL。

**Nginx + PHP-FPM**（含封禁与 clean URL 支持）：

\`\`\`nginx
server {
    listen 80;
    server_name your.domain;
    root /var/www/$ID;
    index index.php;

    location ^~ /sites/ { deny all; }
    location ^~ /proto/ { deny all; }

    location / {
        try_files \$uri \$uri/ @proto;          # 真实文件直出，其余交给入口
    }
    location @proto { rewrite ^ /index.php last; }

    location ~ \.php\$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;   # 按实际环境改
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
    }
}
\`\`\`

## clean URL（可选）

默认链接是 \`/changelog.php\`、\`/api.php?name=x\`（跳板，任何环境可用）。
想要 \`/changelog\`、\`/api/x\`：站点包 \`site.json\` 加 \`"clean_urls": true\` 重新导出，
并让服务器把未知请求 rewrite 到 index.php（Apache 由包内 .htaccess 自动完成；
nginx 用上面的 try_files 配置）。universal 与 clean 两种形态的服务器同时可用，
只是链接形态不同。

## 权限

让 PHP 运行用户可写（站内交互要写文件）：

- \`sites/$ID/state/\` —— 点赞、留言
- \`sites/$ID/CHANGES.md\`、\`sites/$ID/site.json\` —— 「记录一次优化」页会写入

例：\`chown -R www-data:www-data sites/$ID\`

## 数据与内容

- 站点内容全在 \`sites/$ID/data/\`：改 JSON / Markdown / 图片即改内容（图片改完重新导出）
- 迭代记录：访问 \`/changelog.php\`（或 clean URL \`/changelog\`）可在页面上追加
- \`state/\` 里带上了导出时的点赞 / 留言数据，不需要就清空对应的 JSON
MD

echo "已导出独立部署包：$OUT"
[ -n "$VIEWS" ] && echo "视图跳板：$VIEWS（+ api.php）"
echo "本机试跑 : php -S 127.0.0.1:8080 -t \"$OUT\" \"$OUT/index.php\"   # 模拟 rewrite"
echo "           php -S 127.0.0.1:8080 -t \"$OUT\"                # 模拟 nginx 静态直出（无 rewrite）"
