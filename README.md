# Eric's Mac Space（艾瑞克·吴的麦克电脑空间）

一个跑在 Mac 上的**局域网文件服务**：

- 纯 HTML 介绍首页（点击进入 Finder 风格文件管理），数据全部走 PHP JSON 接口
- 文件管理支持：新建 / 查看 / 编辑保存 / 重命名 / 上传 / 下载 / 删除（完整 CRUD）
- 前后端分离、模块拆分：`public/`（前端 + 薄接口）↔ `backend/`（业务逻辑）
- PHP 内置服务器监听 `0.0.0.0:80`，LaunchDaemon 开机自启、崩溃自动拉起
- 局域网 IP 自动探测；首页地址支持跳转 / 复制 / 分享 / 二维码
- 附 SMB 共享脚本，Mac / Windows 均可访问

## 目录结构

```
Sites/
├── AI.md                     # 给 AI 助手的项目规则（必读）
├── README.md                 # 本说明
├── LICENSE                   # MIT
├── .gitignore
├── public/                   # 唯一 Web 根（浏览器只能看到这里）
│   ├── index.html            # 纯 HTML 介绍页
│   ├── finder.html           # Finder 风格文件管理页（大屏适配）
│   ├── router.php            # 内置服务器路由：未知路径 404
│   ├── api/                  # 薄接口层（JSON）
│   │   ├── file.php          # 文件 CRUD / 下载
│   │   └── ip.php            # 当前 IP 与站点地址
│   └── assets/               # 前端静态资源
│       ├── css/              # common / home / finder
│       └── js/               # api / home / finder
├── backend/                  # 业务逻辑（Web 根之外，HTTP 不可直达）
│   ├── bootstrap.php
│   ├── controllers/api.php   # action 分发
│   └── lib/                  # ip.php / auth.php / files.php
├── config/
│   ├── com.ericwu.sites-httpd.plist   # LaunchDaemon（80 端口 / 开机自启）
│   └── auth.example.php               # 认证示例（复制为 auth.php 生效）
├── scripts/
│   ├── install_httpd.sh      # 安装/更新 80 端口服务（需 sudo）
│   └── setup_share.sh        # 配置 SMB 访客共享（需 sudo）
├── storage/                  # 文件管理数据根（Web 根之外，git 忽略内容）
├── docs/                     # DEPLOY.md / SECURITY.md
└── logs/                     # 服务日志（git 忽略）
```

分层原则：**浏览器只能看到 `public/`**；`public/api/` 只做转发，业务逻辑全在 `backend/`；上传数据、配置、脚本、日志都在 Web 根之外。

## 快速开始

```bash
# 1. 安装并启动 80 端口服务（开机自启）
sudo bash scripts/install_httpd.sh

# 2. （可选）配置 SMB 访客共享
sudo bash scripts/setup_share.sh
```

访问（IP 自动探测，以脚本 / 首页显示为准）：

```
http://<局域网IP>/            # 介绍首页
http://<局域网IP>/finder.html # 文件管理
```

依赖：macOS + PHP CLI（Homebrew 安装即可）。

## 给 AI 的说明

修改本项目前请先读 [AI.md](AI.md)：里面有目录规则、接口约定和硬性安全边界。

## 文档

- 部署、迁移、SMB 共享：[docs/DEPLOY.md](docs/DEPLOY.md)
- 安全设计与风险边界：[docs/SECURITY.md](docs/SECURITY.md)

## License

MIT
