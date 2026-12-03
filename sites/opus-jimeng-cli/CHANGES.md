# 迭代记录 — Opus 5.5 + 即梦 CLI：编排、特效、提示词、剪辑全交给模型决定

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 title 长达 37 字，浏览器标签与搜索结果会被截断（证据：site.json "title": "Opus 5.5 + 即梦 CLI：编排、特效、提示词、剪辑全交给模型决定"）
2. layout.php 缺少 favicon、og:title、og:description、og:type 及 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <meta name="description" content="<?= h((string)($site['desc'] ?? '')) ?>"> 之后直接是 <link rel="stylesheet"）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题 37 字过长会被截断；原 desc 无误故保留）
- site.json：按审计问题修补
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.4.0 · 2026-12-02 · 首页双层视图：默认解读层 + 原文对照
### 改了什么
- views/home.php 按 origin 拆「本站解读层 / 原推留档层」；吸顶分段按钮「本站解读 / 原文对照」，对照为左右双栏（窄屏堆叠），选择记忆在 localStorage
- assets 追加对应样式与脚本（模板同步升级）
### 为什么
- 默认呈现本站解读效果，一键即可左右核对原文，验证整理是否忠实
- 修正：favicon 引用改为 proto_url+assets/img 实际文件（原补丁路径 404）

### 下一步
- 视需要按分节对齐左右两栏；考虑移动端横向滑动模式

## v0.3.0 · 2026-12-02 · 内容升级：金句 / 多维解读 / 今日清单
### 改了什么
- content.json 新增 quotes 金句卡片区（4 条原文摘录）、media-guide 成片视频观看指引
- 原文块后新增三个 interpret 解读块：分工模式 callout（含剧本→编排→分镜生成→代码特效→成片流程）、「代码特效为什么关键」、证据边界；source 前新增今日清单 checklist（5 条）
- 新增 720x405 深色场记板封面 assets/img/cover.svg，hero 挂 cover/cover_alt；site.json 版本升至 0.3.0
### 为什么
- 原文是极短推，信息靠转述太薄：用金句固化原话、用解读补价值密度、用清单给行动入口，并明确单条自述的证据边界
### 下一步
- 若 X CDN 可达，补成片视频/截图进 media-guide；观察清单勾选率决定是否加 steps 版复现教程

## v0.2.0 · 2026-12-02 · 导入原推内容
### 改了什么
- `scripts/fetch_link.sh` 抓取并留档 data/raw/（api.fxtwitter.com）
- `scripts/build_x_site.py` 生成 data/source.json、data/content.json；site.json 换成正式标题与简介
### 为什么
- 把这条 X 内容做成独立可浏览、可反馈的原型站
### 下一步
- 人工核对分节与提示词全文；需要时补真实案例数据

## v0.1.0 · 2026-12-02 · 初始化脚手架
### 改了什么
- 由 `bash scripts/new_site.sh` 从 `sites/_template/` 复制生成
### 为什么
- 新建一个原型站，用来验证一个想法
### 下一步
- 把 data/content.json 的占位文案换成真实内容
