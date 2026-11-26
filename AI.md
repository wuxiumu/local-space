# AI.md — 给 AI 助手的项目规则（必读）

> 任何 AI 修改本项目前，先读完本文件。遵守以下约定，避免破坏分层与安全边界。

## 项目一句话

Mac 局域网文件服务：纯 HTML 前端 + PHP JSON 接口 + 文件 CRUD，80 端口开机自启，SMB 共享脚本附带。

## 目录规则（不要破坏）

```
Sites/
├── AI.md / README.md / LICENSE / .gitignore   # 根目录：说明与配置
├── public/          # 唯一 Web 根（浏览器只能看到这里）
│   ├── index.html   # 纯 HTML 介绍页（无 PHP，数据通过 API 拉取）
│   ├── finder.html  # Finder 风格文件管理页
│   ├── api/         # 薄接口层：file.php / ip.php / upload.php（分块上传），只做转发，不写业务
│   ├── assets/      # 前端静态资源：css / js / vendor（qrcodejs、resumablejs、CodeMirror 均本地化，不用 CDN）
│   └── router.php   # PHP 内置服务器路由：未知路径一律 404
├── backend/         # 业务逻辑（Web 根之外，HTTP 不可直达）
│   ├── bootstrap.php        # 常量 + json_out + 模块加载
│   ├── controllers/api.php  # action -> 模块分发
│   └── lib/                 # ip.php / auth.php / files.php / upload.php
├── config/          # LaunchDaemon plist、auth.example.php（真实 auth.php 不入库）
├── scripts/         # install_httpd.sh（80端口服务）、setup_share.sh（SMB）
├── storage/         # 文件管理数据根（git 忽略内容，保留目录）
├── docs/            # DEPLOY.md / SECURITY.md
└── logs/            # 服务日志（git 忽略）
```

## 硬性规则

1. **Web 根只能是 `public/`**。新的 PHP 业务代码放 `backend/`，`public/api/` 里只写薄转发。
2. **文件操作只允许落在 `backend/lib/files.php` 约定的 `STORAGE_DIR`（storage/）内**，必须经过 `f_existing()` 校验，禁止绕过。
3. **前后端通信只用 JSON**（下载/分块探测除外）：`/api/file.php?action=...`，统一 `{ok, msg, ...}` 结构；大文件上传走 `/api/upload.php`（Resumable.js 分块 + 断点续传，合并后落盘 `storage/`）。
4. **前端不写内联业务逻辑**：HTML 引 `assets/js/*.js`，样式引 `assets/css/*.css`；`index.html` 保持纯 HTML。
5. **改后端不需要重启服务**（PHP 每请求加载）；改 `plist` 参数才需要重跑 `scripts/install_httpd.sh`。
6. **不要把真实密钥/密码提交进仓库**：`config/auth.php` 已被 `.gitignore` 忽略。
7. **不要把端口 80 服务暴露到公网**：本项目无 CSRF / 上传白名单 / 限流，仅限可信内网（详见 docs/SECURITY.md）。

## 常用验证命令

```bash
php -l <改动的php文件>
curl 'http://127.0.0.1/api/file.php?action=list&dir='
curl -o /dev/null -w '%{http_code}\n' http://127.0.0.1/            # 200
curl -o /dev/null -w '%{http_code}\n' http://127.0.0.1/unknown     # 404
```

## 运行环境

- macOS + PHP CLI（Homebrew），LaunchDaemon：`com.ericwu.sites-httpd`（0.0.0.0:80，`public/` 为根，router.php 兜底）
- 文档：部署 docs/DEPLOY.md，安全 docs/SECURITY.md
