# 通用配置与跨平台部署说明 (`docs/CONFIG.md`)

本项目已去除个人化与单平台硬编码，可直接部署到 **macOS、Ubuntu/Debian/CentOS Linux 服务器、树莓派、NAS 或 Windows（PHP 8.0+）**。

## 1. 环境要求

- **PHP 8.0+**（推荐启用常用扩展：`json`、`mbstring`、`zip`——`zip` 扩展用于后台一键打包下载插件）
- **零 Node.js / 零构建步骤 / 零外部 CDN**：所有开源前端库（Tabler、Chart.js、Marked、CodeMirror 5、QRCode、Resumable）均已离线内置在 `public/assets/vendor/`。

## 2. 配置优先级（零改代码定制）

配置按以下优先级自动合并（后者覆盖前者）：

1. **`config/site.example.php`** — 开源仓库默认模板（请勿写入隐私）
2. **`config/site.php`** — 本地 PHP 覆盖文件（已加入 `.gitignore`，复制 `site.example.php` 修改即可）
3. **环境变量** — 适合 Docker / systemd / 云服务器注入：
   - `SPACE_TITLE`：站点标题
   - `SPACE_SUBTITLE`：站点副标题
   - `SPACE_BRAND_MARK`：Logo 简标（1-4 字符）
   - `SPACE_FOOTER_NOTE`：页脚文案
   - `SPACE_PUBLIC_URL`：固定公网/域名访问地址（如 `https://space.example.com/`）
   - `SPACE_SMB_ENABLED`：是否显示 SMB 共享地址（`1`/`0`）
   - `SPACE_SMB_SHARE`：SMB 共享目录名（默认 `Sites`）
4. **`data/site-settings.json`** — 在 `/admin.html#settings` 后台界面保存后自动生成（已加入 `.gitignore`）

## 3. 任意机器快速启动

### 方式 A：PHP 内置服务器（任意系统一行命令）

```bash
php -S 0.0.0.0:8080 -t public public/router.php
```

打开浏览器访问：
- `http://127.0.0.1:8080/` — 插件化大屏首页
- `http://127.0.0.1:8080/admin.html` — 统一开源管理后台（Tabler）
- `http://127.0.0.1:8080/finder.html` — Finder 风格文件管理

### 方式 B：Nginx + PHP-FPM（Linux 服务器推荐）

将站点根目录指向 `public/`（切勿指向项目根目录！），示例配置：

```nginx
server {
    listen 80;
    server_name space.example.com;
    root /var/www/local-space/public;
    index index.html;

    location ^~ /p/ {
        try_files $uri /router.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    location / {
        try_files $uri $uri/ =404;
    }
}
```

### 方式 C：macOS 开机自启（LaunchDaemon 80 端口）

```bash
sudo bash scripts/install_httpd.sh
```

## 4. 目录权限说明

确保 PHP 运行用户对以下目录有写权限（其余代码目录均可只读）：

- `storage/` — Finder 文件管理与上传目录
- `data/` — 后台站点配置（`site-settings.json`）与插件运行状态（`plugins-state.json`）
- `sites/*/state/` — 原型站互动状态（点赞/反馈等）
- `plugins/*/` — 仅当需要在后台通过 CodeMirror 在线修改插件源码时需要写权限

## 5. 安全提示

- 若需对外网开放，请先复制 `config/auth.example.php` 为 `config/auth.php` 开启访问鉴权，并在反代层配置 HTTPS 与限流（详见 `docs/SECURITY.md`）。
- 切勿将 `backend/`、`plugins/`、`sites/`、`config/`、`data/`、`storage/` 暴露为 Web 根目录，唯一 Web 根永远是 `public/`。
