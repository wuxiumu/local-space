# AI.md — 给 AI 助手的项目规则（必读）

> 任何 AI 修改本项目前，先读完本文件。遵守以下约定，避免破坏分层与安全边界。

## 项目一句话

Mac 局域网文件服务 + 原型站框架：纯 HTML 前端 + PHP JSON 接口 + 文件 CRUD；`sites/<id>/` 一个目录包 = 一个可交互的原型站（`/p/<id>/`）。80 端口开机自启，SMB 共享脚本附带。

## 目录规则（不要破坏）

```
Sites/
├── AI.md / README.md / LICENSE / .gitignore   # 根目录：说明与配置
├── public/          # 唯一 Web 根（浏览器只能看到这里）
│   ├── index.html   # 插件化大屏首页（固定搜索导航 + 标准插槽，无 PHP）
│   ├── admin.html   # 统一开源管理后台（基于本地 Tabler + Marked + CodeMirror 5）
│   ├── finder.html  # Finder 风格文件管理页
│   ├── api/         # 薄接口层：file / ip / upload / proto / system / config / plugin，只做转发
│   ├── assets/      # 前端静态资源：css / js / vendor（Tabler、Chart.js、Marked、CodeMirror、QRCode、Resumable 均本地化，不用 CDN）
│   └── router.php   # PHP 内置服务器路由：/p/ 前缀交给原型框架，其余未知路径一律 404
├── plugins/         # 首页插件包（Web 根之外）：一个目录 = 一个独立可改、可下载 ZIP 的插件
│   ├── system-monitor/   #   slot: dashboard，跨平台运行状态大屏 + Chart.js 曲线
│   ├── site-catalog/     #   slot: main，图文卡片流 + 创建时间 + 无限下拉
│   └── quick-workspace/  #   slot: footer-top，快捷工作区与扩展提示
├── backend/         # 业务逻辑（Web 根之外，HTTP 不可直达）
│   ├── bootstrap.php        # 常量 + json_out + 模块加载
│   ├── controllers/api.php  # action -> 模块分发
│   ├── lib/                 # config / plugins / system / ip / auth / files / upload
│   └── proto/               # 原型站框架内核 + catalog.php（图文卡片与创建时间采集）
│       ├── dispatch.php     #   入口：解析 /p/{site}/{route}
│       ├── lib.php          #   站点加载 / 数据 / 渲染 / 接口 / 状态存储 / 迭代记录
│       ├── static.php       #   静态资源输出（白名单 + realpath 校验）
│       ├── views/ api/      #   框架默认视图（changelog）与默认接口（ping / changes）
│       └── assets/          #   默认视图的 css / js（经 /p/_static/ 访问）
├── sites/          # 原型站点包（Web 根之外）：一个子目录 = 一个站点
│   ├── _template/           #   脚手架，下划线开头不会被路由、不会被列出
│   └── <id>/                #   site.json / data/ / views/ / api/ / assets/ / state/ / CHANGES.md
├── config/          # LaunchDaemon plist、auth.example.php（真实 auth.php 不入库）
├── scripts/         # install_httpd.sh（80端口服务）、setup_share.sh（SMB）、new_site.sh（新建站点包）、export_site.sh（导出独立部署包）、fetch_link.sh（外部链接统一抓取）
├── storage/         # 文件管理数据根（git 忽略内容，保留目录）
├── docs/            # DEPLOY.md / SECURITY.md / PROTO.md（原型框架说明）
└── logs/            # 服务日志（git 忽略）
```

## 硬性规则

1. **Web 根只能是 `public/`**。新的 PHP 业务代码放 `backend/`，`public/api/` 里只写薄转发。
2. **文件操作只允许落在 `backend/lib/files.php` 约定的 `STORAGE_DIR`（storage/）内**，必须经过 `f_existing()` 校验，禁止绕过。
3. **前后端通信只用 JSON**（下载/分块探测除外）：`/api/file.php?action=...`，统一 `{ok, msg, ...}` 结构；大文件上传走 `/api/upload.php`（Resumable.js 分块 + 断点续传，合并后落盘 `storage/`）。
4. **前端不写内联业务逻辑**：HTML 引 `assets/js/*.js`，样式引 `assets/css/*.css`；`index.html` 保持纯 HTML。站点包同理：样式放 `assets/css`，脚本放 `assets/js`。
5. **改后端不需要重启服务**（PHP 每请求加载）；改 `plist` 参数才需要重跑 `scripts/install_httpd.sh`。
6. **不要把真实密钥/密码提交进仓库**：`config/auth.php` 已被 `.gitignore` 忽略。
7. **不要把端口 80 服务暴露到公网**：本项目无 CSRF / 上传白名单 / 限流，仅限可信内网（详见 docs/SECURITY.md）。

## 首页插件体系（`plugins/<id>/`）与开源通用化规则

7a. **首页所有新功能一律以插件包形式追加在 `plugins/<id>/`**，不要把新业务硬塞进 `public/index.html` 或 `home.js`；每个插件必须包含 `plugin.json`（含 `slot`/`order`/`ai_hint`/`config`）、`README.md`，按需包含 `view.html`、`style.css`、`script.js`、`api.php`（`api.php` 必须 `return` 数组或闭包，禁止直接 `echo`）。可用 `bash scripts/new_plugin.sh <id> "<名称>" [slot]` 一键建包，规范见 `docs/PLUGINS.md`。
7b. **保持开源可移植性**：不要在源码中硬编码个人姓名、固定盘符或单平台专属命令；站点标题、SMB、分页数等走 `backend/lib/config.php`（`config/site.example.php` + 本地 `config/site.php` + 环境变量 + `data/site-settings.json`），新后端后台页面统一复用本地化 `public/assets/vendor/tabler/` 开源框架与已有 vendor 插件。

## 原型站框架（/p/）—— 站点包怎么改

8. **站点包只放在 `sites/<id>/`**，经 `router.php` → `backend/proto/dispatch.php` 访问；永远不要把站点包或数据放进 `public/`。约定与函数见 docs/PROTO.md。
9. **站点包的分工**：内容只动 `data/`，样式只动 `views/` + `assets/`，要接口就在 `api/` 加一个文件（`return` 数组，不要 `echo`）。接口里的可写状态只用 `proto_state()` / `proto_state_save()` / `proto_state_update()`，落在 `state/<name>.json`。模板和接口里的站内链接一律用 `proto_url()` / `proto_res()` 生成，**不要手写 URL**——站点包还要被 `scripts/export_site.sh` 导出成独立部署，那边有 universal（`<view>.php` 跳板 + 平铺真实资源，零配置）与 clean（`clean_urls: true` + rewrite）两种链接形态，全由 `proto_url()` 按模式自动生成。
10. **框架对站点包的写入只有三处**：`state/*.json`、`CHANGES.md`、`site.json`，一律原地覆盖。服务以 root 运行，**不要用「写临时文件再 rename」改 git 跟踪的文件**，那会把文件变成 root 所有。
11. **每次改动站点包，必须在 `CHANGES.md` 顶部追加一条**：`## v版本 · 日期 · 标题` + `改了什么 / 为什么 / 下一步`，并同步 `site.json` 的 `version` 与 `updated`（手写或调 `proto_changes_append()` 都行）。`dist/` 是 `export_site.sh` 的产物（git 忽略），改完站点包重新导出即可，不要手改 `dist/` 里的文件。
12. **路径永远过白名单**：id / 视图名 / 接口名用正则，文件路径用 `proto_resolve()`；不要拿用户输入去拼 `include` / `readfile` 的路径。

## 外部链接内容接入（统一标准，不许随机）

13. **收到 x.com / twitter.com 链接要做站点时，一律先跑 `bash scripts/fetch_link.sh <链接> sites/<id>/data/raw`**：固定通道顺序 fxtwitter（重试至完整 JSON）→ vxtwitter → 都失败才允许 browser-use 兜底；不要直接 curl x.com 页面（JS 壳，内容残缺、结果随机）。
14. **转载型站点必须留档**：原始响应存 `data/raw/tweet.json`，提取稿存 `data/raw/article.md`，`data/source.json` 写 url / author / published_at / fetched / fetched_via，页面用 `views/blocks/source.php` 展示来源。
15. **新域名类型接入时**，先给 `fetch_link.sh` 增加一条固定通道（含校验与降级说明），再开始做站；目标是同一条链接任何时候、任何会话抓出来的东西一致。
16. **转载型站点的内容标准（每站五件套）**：①图文——X 图片 CDN 本机不可达，用本地 SVG 图解卡（`assets/img/cover.svg`，720×405，`hero.cover` 只写 `img/cover.svg` 相对路径）+「原推媒体导览」块（说明各图/视频讲了什么并回链原文）；②金句——`quotes` 卡片区，引文必须与 `data/raw/article.md` 逐字一致（允许仅压平换行；不得改标点、加句号、拼接句子，跨段引用拆成多张卡）；③今日清单——`checklist` 块，把文章转成当天可勾选的行动项（≥4 条，源于原文）；④多维度解读——≥3 个 `origin:"interpret"` 块（机制拆解/适用边界/风险与利益相关/数据可信度等，编造内容禁止，推演须注明「本站分析」）；⑤来源与反馈块。批量建多站时按「一个智能体一个站点包」分工，最后由主控统一复检逐字引用与渲染。
16a. **站点自我介绍四件套（合集自动收录的依据）**：凡做 X 站，务必写好 ①`site.json` 的 title/desc/version/updated ②`data/source.json` 的 url/author.handle/kind ③`hero.kicker`＝分类（AI变现与起号 / 提示词与Agent工作流 / 案例拆解 / AI工具实测 / 认知方法论 / 闲鱼电商，或自拟→进「更多 X 站」）④`hero.cover`＝`img/xxx.svg`（放在包内 assets/）。`sites/ai-intel-hub` 的 sitesgrid live 块每次打开实时扫描，满足「source.url 在 x.com/twitter.com」即自动出现在合集，**不需要改合集页面**；新分组名加进 sitesgrid.php 的 `$known` 或在 site.json 加 `hub.category` 显式声明。缺封面的 X 站跑 `python3 scripts/gen_infographic.py`：自动用站点自我介绍（标题/要点/作者/平台快照）生成 `assets/img/infographic.svg` 并回填 hero.cover（已有封面的一律跳过，不覆盖），合集侧 collect.php 对无 hero.cover 的站兜底用该图。

## 常用验证命令

```bash
php -l <改动的php文件>
curl 'http://127.0.0.1/api/file.php?action=list&dir='
curl 'http://127.0.0.1/api/proto.php?action=list'          # 原型站列表
curl -o /dev/null -w '%{http_code}\n' http://127.0.0.1/            # 200
curl -o /dev/null -w '%{http_code}\n' http://127.0.0.1/unknown     # 404
curl -o /dev/null -w '%{http_code}\n' http://127.0.0.1/p/<id>/     # 200
curl http://127.0.0.1/p/<id>/api/ping                          # {"ok":true,"pong":true,...}
```

## 运行环境

- macOS + PHP CLI（Homebrew），LaunchDaemon：`com.ericwu.sites-httpd`（0.0.0.0:80，`public/` 为根，router.php 兜底）
- 文档：部署 docs/DEPLOY.md，安全 docs/SECURITY.md，原型框架 docs/PROTO.md
