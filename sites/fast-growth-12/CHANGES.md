# 迭代记录 — 提升自己最快的12个方式

## v0.3.1 · 2026-12-03 · 恢复「本站解读」双层视图，保留纯 Markdown 原文对照
### 改了什么
- 在 `data/content.json` 中恢复 `origin: "interpret"` 的「核心闭环」「三周落地顺序」与「今日成长打卡清单」块，同时保留 `origin: "original"` 的纯 Markdown 原文与一键复制功能
- 更新 `site.json` 导航与版本号
### 为什么
- 双层视图（本站解读 / 原文对照）需要同时具备两类区块，上一版误删了 `interpret` 区块导致「本站解读」视图为空
### 下一步
- 按需补充第 11、12 条原文

## v0.3.0 · 2026-12-03 · 重构为纯 Markdown 原文对照并支持一键复制
### 改了什么
- 新增 `data/original.md`（100% 逐字保留原文内容与顺序）、`api/raw.php`、`views/blocks/markdown.php`
- 精简 `data/content.json`，移除拆散的卡片/解读块，改为单页纯 Markdown 原文展示，支持「查看 MD 源码 / 返回阅读视图」切换与「复制 Markdown 原文」一键复制
### 为什么
- 用户反馈原版块拆散较乱、原文对照不符、非纯 Markdown 格式且缺少复制功能
### 下一步
- 保持原文纯净，按需补充第 11、12 条原文

## v0.2.0 · 2026-12-03 · 完成正文编排、青绿成长主题与行动清单
### 改了什么
- 写入 `data/content.json`：梳理原文 1–10 条核心方式（并校正第 8–10 条 OCR 错位与错字），提炼成长闭环、三周落地顺序及今日打卡清单
- 新增 `assets/img/cover.svg`：阶梯上升图形 + 成长关键词封面图
- 调整 `assets/css/site.css` 为清透青绿 + 暖琥珀主题，更新 `site.json` 导航与版本信息
### 为什么
- 根据用户提供的「提升自己最快的12个方式」原文，构建清晰可执行的成长指南站
### 下一步
- 如补充第 11、12 条原文，可直接追加至 `data/content.json`

## v0.1.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 desc 结尾无标点，作为搜索摘要或社交卡片描述时观感不完整（证据：site.json "desc": "一句话说明这个原型要验证什么想法"）
2. layout.php 缺少 og:title、og:description、og:type 及 favicon、theme-color，导致社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <meta name="description" content="<?= h((string)($site['desc'] ?? '')) ?>"> 之后直接是 stylesheet link）
3. site.js 同步加载阻塞页面渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（bl 审计建议）
- site.json：按审计问题修补
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.1.0 · 2026-12-03 · 初始化脚手架
### 改了什么
- 由 `bash scripts/new_site.sh` 从 `sites/_template/` 复制生成
### 为什么
- 新建一个原型站，用来验证一个想法
### 下一步
- 把 data/content.json 的占位文案换成真实内容
