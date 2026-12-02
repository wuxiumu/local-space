# 迭代记录 — 闲鱼挂开发三档：爬虫 500-2000、办公自动化 1500-5000、小程序/网站 5000-30000

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json title 53字过长，浏览器标签与搜索结果会被截断（证据：site.json "title": "闲鱼挂开发三档：爬虫 500-2000、办公自动化 1500-5000、小程序/网站 5000-30000"）
2. layout.php 缺少 favicon、og:title、og:description、og:type、theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <meta name="description"...> 之后直接 <link rel="stylesheet"...>，无任何 meta og 或 link icon）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原 title 53字含全部价格区间，浏览器标签必被截断；原 desc 113字超限且含多余空格，精简至110字内并保留核心流程）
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

## v0.3.1 · 2026-12-02 · 金句复核：逐字对齐原文
### 改了什么
- 复检发现金句区个别引文存在跨行拼接/引号样式改动，已替换为与 data/raw/article.md 逐字一致的原文行
### 为什么
- 金句必须一字不差；允许的仅是「保留原标点、压平换行」的展示性处理
### 下一步
- 跨段引用拆成多张卡，不做句子拼接

## v0.3.0 · 2026-12-02 · 内容升级：金句 / 多维解读 / 今日清单
### 改了什么
- `data/content.json`：takeaways 后新增金句卡片区（quotes，3 条原文一字不差）；原文块后、source 前新增三个本站解读块——报价结构拆解（callout，含与同作者海报三档法的对照）、AI 开发接单的隐形成本、证据边界；source 前新增今日清单（checklist，5 条可勾选）；hero 增加封面图引用
- 新增 `assets/img/cover.svg`：720×405 深色价签风封面，三档价格阶梯 500→30000 +「交付物定价，不是工时定价」
- `site.json` version 0.2.0 → 0.3.0
### 为什么
- 原推很短，站点质量靠解读区拉开：把「区间价→定金→可见交付物→月费」的报价结构、AI 接单的人肉成本与证据边界讲透，并给读者可当天执行的清单
### 下一步
- 若作者后续晒出成交数据，补真实案例区；视反馈考虑增加与 xianyu-poster 站的互链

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
