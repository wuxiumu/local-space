# Eric's Mac Space（艾瑞克·吴的麦克电脑空间）

一个跑在 Mac 上的**局域网文件服务 + 原型站框架**：

- 纯 HTML 介绍首页（点击进入 Finder 风格文件管理），数据全部走 PHP JSON 接口
- 文件管理支持：新建 / 查看 / 编辑保存 / 重命名 / 上传 / 下载 / 删除（完整 CRUD）
- 原型站框架：`sites/<id>/` 一个目录包 = 一个可交互原型站（`/p/<id>/`），数据、模板、接口三分，自带迭代记录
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
│   ├── index.html            # 纯 HTML 介绍页（含原型站列表）
│   ├── finder.html           # Finder 风格文件管理页（大屏适配）
│   ├── router.php            # 内置服务器路由：/p/ 交给原型框架，其余未知路径 404
│   ├── api/                  # 薄接口层（JSON）
│   │   ├── file.php          # 文件 CRUD / 下载
│   │   ├── ip.php            # 当前 IP 与站点地址
│   │   └── proto.php         # 原型站列表
│   └── assets/               # 前端静态资源
│       ├── css/              # common / home / finder
│       └── js/               # api / home / finder
├── backend/                  # 业务逻辑（Web 根之外，HTTP 不可直达）
│   ├── bootstrap.php
│   ├── controllers/api.php   # action 分发
│   ├── lib/                  # ip.php / auth.php / files.php
│   └── proto/                # 原型站框架内核（路由 / 渲染 / 接口 / 状态 / 迭代记录）
├── sites/                    # 原型站点包（Web 根之外）
│   ├── _template/            # 脚手架
│   └── shadow-outfit-skill/  # 示例：「穿搭衣影」开源 Skill 解读站
├── config/
│   ├── com.ericwu.sites-httpd.plist   # LaunchDaemon（80 端口 / 开机自启）
│   └── auth.example.php               # 认证示例（复制为 auth.php 生效）
├── scripts/
│   ├── install_httpd.sh      # 安装/更新 80 端口服务（需 sudo）
│   ├── setup_share.sh        # 配置 SMB 访客共享（需 sudo）
│   ├── new_site.sh           # 新建一个原型站点包
│   └── export_site.sh        # 把站点包导出成可独立部署的项目（dist/<id>/）
├── storage/                  # 文件管理数据根（Web 根之外，git 忽略内容）
├── docs/                     # DEPLOY.md / SECURITY.md / PROTO.md
└── logs/                     # 服务日志（git 忽略）
```

分层原则：**浏览器只能看到 `public/`**；`public/api/` 只做转发，业务逻辑全在 `backend/`；站点包、上传数据、配置、脚本、日志都在 Web 根之外。

## 快速开始

```bash
# 1. 安装并启动 80 端口服务（开机自启）
sudo bash scripts/install_httpd.sh

# 2. （可选）配置 SMB 访客共享
sudo bash scripts/setup_share.sh

# 3. （可选）新建一个原型站
bash scripts/new_site.sh my-idea "我的想法"

# 4. （可选）把某个站点包导出成独立项目，部署到自己的服务器
bash scripts/export_site.sh my-idea
```

访问（IP 自动探测，以脚本 / 首页显示为准）：

```
http://<局域网IP>/                   # 介绍首页（含原型站列表）
http://<局域网IP>/finder.html        # 文件管理
http://<局域网IP>/p/<id>/            # 原型站，如 /p/shadow-outfit-skill/
```

依赖：macOS + PHP CLI（Homebrew 安装即可）。导出的独立部署包要求目标服务器 PHP 8.0+。

## 给 AI 的说明

修改本项目前请先读 [AI.md](AI.md)：里面有目录规则、接口约定和硬性安全边界。

## 文档

- 部署、迁移、SMB 共享：[docs/DEPLOY.md](docs/DEPLOY.md)
- 安全设计与风险边界：[docs/SECURITY.md](docs/SECURITY.md)
- 原型站框架：目录包结构、内容块、接口写法、迭代记录：[docs/PROTO.md](docs/PROTO.md)

## License

MIT
