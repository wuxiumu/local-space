# 迭代记录 — 信息差时代结束了：三个列表 + AI 分析 + 7 天验证付费的完整流程

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 title 长达36字且含写死的「5条」数量，浏览器标签会被截断且内容增长后失真（证据：site.json "title": "信息差时代结束了：三个列表 + AI 分析 + 7 天验证付费的完整流程"）
2. layout.php 缺少 og:title、og:description、og:type、favicon 和 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <meta name="description"...> 之后直接是 <link rel="stylesheet"...>）
3. site.js 同步加载阻塞页面渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题36字过长且含易失真的硬编码数字，缩短至25字并移除写死数量，确保浏览器标签与搜索结果不被截断）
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
- `data/content.json`：takeaways 后新增 cards 金句区（6 张卡，quote 一字不差摘自原文）
- 新增三个 origin=interpret 解读块：callout「这套流程的本质」（信息差→理解差→执行差 + 输入→结构化→验证→反馈循环，对应精益创业/客户开发）、steps「适用人群与失效场景」、richtext「作者的立场与数据」
- source 前新增 checklist「今日清单：7 天验证第一步」（8 条当天可执行动作，均源于原文）与 richtext media-guide（原推封面图与链接说明）
- 新增 `assets/img/cover.svg`（720×405 深色封面卡），hero 增加 cover / cover_alt
### 为什么
- 让读者先被金句钩住、再看方法论本质与适用边界，最后落到今天就能做的动作；补上图与数据边界说明，避免把方法论当成功案例
### 下一步
- 收集读者勾选清单的反馈；视情况把 Day 1–7 拆成可勾选的逐日计划

## v0.2.0 · 2026-12-02 · 导入原推内容
### 改了什么
- `scripts/fetch_link.sh` 抓取并留档 data/raw/（api.fxtwitter.com）
- `scripts/build_x_site.py` 生成 data/source.json、data/content.json、data/prompt-*.md 与 api/prompt.php；site.json 换成正式标题与简介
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
