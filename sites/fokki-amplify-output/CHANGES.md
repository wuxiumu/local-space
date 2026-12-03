# 迭代记录 — 用 AI 的三种人：使用者省时间，操盘手用 AI 放大产出

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 title 长达 29 字，超出浏览器标签与搜索结果展示建议上限（≤28），会被截断（证据：site.json "title": "用 AI 的三种人：使用者省时间，操盘手用 AI 放大产出"）
2. layout.php 缺少 og:title、og:description、og:type、favicon 及 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 会 404（证据：views/layout.php <meta name="description" content="..."></title> 之后直接是 stylesheet，无任何 Open Graph 或 favicon 标签）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题 29 字偏长，精简至 21 字避免截断，同时保留核心对比语义）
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

## v0.3.1 · 2026-12-02 · 金句复核：逐字对齐原文
### 改了什么
- 复检发现金句区个别引文存在跨行拼接/引号样式改动，已替换为与 data/raw/article.md 逐字一致的原文行
### 为什么
- 金句必须一字不差；允许的仅是「保留原标点、压平换行」的展示性处理
### 下一步
- 跨段引用拆成多张卡，不做句子拼接

## v0.3.0 · 2026-12-02 · 内容升级：金句 / 多维解读 / 今日清单
### 改了什么
- 新增金句区（cards id=quotes）：4 张英文原句卡，中文标题 + 翻译点评
- 新增多维解读 3 块（origin=interpret）：分类学的真正用途（自检在哪个循环，khazix 中台 / alexfinn 多线程为 Type 3 实例）、从 User 到 Operator 的最小台阶（SOP→半自动→度量倍数→再自动化）、对这类帖子的免疫力（收入区间无证据，X 增长文体：拿框架、别信数字）
- 新增今日清单（checklist id=checklist，5 条可勾选）；新增 720×405 深色封面 assets/img/cover.svg（三级阶梯 +「省时间 × 放大产出」），hero 引用 cover/cover_alt
### 为什么
- v0.2 只有原文照录，缺「读完带走什么」：金句压缩论点，解读给自检与行动路径，免疫力提醒数字存疑
### 下一步
- 视反馈决定是否补 khazix / alexfinn 的站内互链；核对封面在窄屏下的裁切表现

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
