# 迭代记录 — 王大浪：国内 AI 自媒体三步公式，最后拼「行业 × AI」的护城河

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 title 长达34字且含易失真的具体数字，浏览器标签与搜索结果会被截断（证据：site.json "title": "王大浪：国内 AI 自媒体三步公式，最后拼「行业 × AI」的护城河"）
2. layout.php 缺少 og:title、og:description、og:type、favicon 及 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 会404（证据：views/layout.php <meta name="description"...> 之后直接是 <link rel="stylesheet"...>，无任何 Open Graph 或 favicon 标签）
3. layout.php 底部同步加载 site.js 阻塞页面渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题34字过长且含具体步骤数易失真，原desc写死数量不利于内容增长）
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
### 下一步
- 视需要按分节对齐左右两栏；考虑移动端横向滑动模式

## v0.3.0 · 2026-12-02 · 内容升级：金句 / 多维解读 / 今日清单
### 改了什么
- 新增金句区 cards（id=quotes，origin=original，5 张，引文一字不差取自原文）
- 原文块后新增 3 个 origin=interpret 解读块：steps 三步公式的可迁移骨架（对照 jasonyu「真诚利他+主动出击」）、callout 数字水分清单、richtext 教程复述的版权边界
- 新增 checklist（id=checklist，今日清单，5 条今天可做的合规动作）；source 块前就位
- 新增 720x405 深色封面 assets/img/cover.svg（三步阶梯 + 「10w+/月？」审视问号），hero 挂 cover/cover_alt
### 为什么
- 原清单标记「不相关」，本站维持留档定位：把口号式数字拆解为可迁移方法、数字水分与版权边界三层审视，并给读者今天就能执行的合规动作，不改成推广口吻
### 下一步
- 若作者补充后台数据或平台原创规则有新变化，更新数字水分清单与版权边界两块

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
