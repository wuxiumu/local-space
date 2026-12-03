# Local Space · 开源自托管大屏工作台与原型站框架

一个**零构建、离线可用、跨平台**的开源个人/团队工作站框架：**纯 HTML + JS + CSS + PHP JSON 接口 + 插件化首页 + 原型站包 + Finder 文件管理 + Tabler 统一后台**。

克隆到任意 macOS / Linux / Windows（PHP 8.0+）电脑或服务器即可一行命令启动。

## 核心特性

- **插件化大屏首页（`plugins/<id>/`）**
  - 首页按标准插槽（`nav-extra` / `dashboard` / `main` / `footer-top`）组装，所有首页模块均为自包含插件包（`plugin.json` + `README.md` + `view.html` + `style.css` + `script.js` + 可选 `api.php`）。
  - 顶栏内置 **「📍 插件位」标注模式**：一键高亮页面所有插槽与插件目录路径，直接复制路径给 AI 精准修改，支持一键下载插件 ZIP 包。
  - 内置 3 个开箱即用插件：
    - `plugins/system-monitor/`：跨平台主机运行现状大屏（CPU 负载 + Chart.js 实时曲线、内存分布、磁盘容量、电源电池、网络/SMB、定时刷新）。
    - `plugins/site-catalog/`：原型站图文卡片库（16:9 封面、**每卡显示创建时间与更新时间**、固定搜索导航联动、多维筛选排序、**IntersectionObserver 无限下拉加载**）。
    - `plugins/quick-workspace/`：快捷工作区与扩展指引（示范纯前端插件）。
- **统一开源后台（`/admin.html`）**
  - 基于本地化 **Tabler (MIT)** 开源后台框架构建，集成 **Marked.js**（预览插件 `README.md`）与 **CodeMirror 5**（语法高亮在线编辑插件源码）。
  - 支持插件启停、插槽与权重调整、在线改源码、**ZIP 打包下载**、以及零改代码的通用站点配置。
- **Finder 风格文件管理（`/finder.html`）**
  - 支持新建、查看、CodeMirror 编辑、重命名、Resumable.js 大文件分块断点续传、下载、删除。
- **原型站框架（`sites/<id>/` → `/p/<id>/`）**
  - 一个目录包即一个独立可交互原型站，支持导出为独立部署包（`scripts/export_site.sh`）。
- **开源前端库全部本地化（零 CDN 依赖）**
  - `public/assets/vendor/` 内置：Tabler Core、Chart.js、Marked、CodeMirror 5、QRCode.js、Resumable.js（均为 MIT 协议）。

## 快速开始（任意电脑 / 服务器）

```bash
# 1. 启动服务（PHP 8.0+，无需安装 Node / Composer）
php -S 0.0.0.0:8080 -t public public/router.php

# 2. （可选）自定义配置：复制模板为本地配置，或直接在后台 /admin.html#settings 修改
cp config/site.example.php config/site.php

# 3. （可选）新建一个首页插件包
bash scripts/new_plugin.sh my-widget "我的首页小组件" main

# 4. （可选）新建一个原型站
bash scripts/new_site.sh my-idea "我的想法"

# 5. （可选，macOS）安装为 80 端口开机自启服务
sudo bash scripts/install_httpd.sh
```

启动后访问：
- `http://127.0.0.1:8080/` — 插件化大屏首页
- `http://127.0.0.1:8080/admin.html` — 统一开源后台（插件管理 / 站点配置 / ZIP 下载）
- `http://127.0.0.1:8080/finder.html` — Finder 风格文件管理
- `http://127.0.0.1:8080/p/<id>/` — 任意原型站点

## 目录结构

```text
Sites/
├── AI.md / README.md / LICENSE / .gitignore
├── public/                   # 唯一 Web 根（浏览器只能看到这里）
│   ├── index.html            # 插件化大屏首页（固定搜索导航 + 标准插槽）
│   ├── admin.html            # 统一开源管理后台（Tabler + Marked + CodeMirror）
│   ├── finder.html           # Finder 风格文件管理
│   ├── router.php            # PHP 内置服务器路由
│   ├── api/                  # 薄接口层：config / plugin / system / proto / file / upload / ip
│   └── assets/               # css / js / vendor（全部离线本地化 MIT 开源库）
├── plugins/                  # 首页插件包（Web 根之外，独立可修改、可 ZIP 下载）
│   ├── system-monitor/       #   主机运行状态大屏插件（slot: dashboard）
│   ├── site-catalog/         #   图文卡片库与无限下拉插件（slot: main）
│   └── quick-workspace/      #   快捷工作区扩展插件（slot: footer-top）
├── backend/                  # 业务逻辑（Web 根之外）
│   ├── bootstrap.php
│   ├── lib/                  # config / plugins / system / ip / auth / files / upload
│   ├── controllers/api.php
│   └── proto/                # 原型站框架内核 + 目录索引 catalog.php
├── sites/                    # 原型站点包（Web 根之外）
├── config/                   # site.example.php / auth.example.php / LaunchDaemon 示例
├── data/                     # 运行期站点配置与插件状态（不入库）
├── scripts/                  # new_plugin.sh / new_site.sh / export_site.sh / install_httpd.sh
├── storage/                  # 文件管理数据根
└── docs/                     # PLUGINS.md / CONFIG.md / DEPLOY.md / PROTO.md / SECURITY.md
```

## 文档索引

- 插件化开发、插槽地图与 AI 协作指南：[docs/PLUGINS.md](docs/PLUGINS.md)
- 通用配置与跨平台（macOS / Linux / Nginx）部署：[docs/CONFIG.md](docs/CONFIG.md)
- 给 AI 助手的项目规则（必读）：[AI.md](AI.md)
- 原型站框架约定：[docs/PROTO.md](docs/PROTO.md)
- 安全边界说明：[docs/SECURITY.md](docs/SECURITY.md)

## License

MIT
