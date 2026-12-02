# 迭代记录 — __TITLE__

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

## v0.1.0 · __DATE__ · 初始化脚手架
### 改了什么
- 由 `bash scripts/new_site.sh` 从 `sites/_template/` 复制生成
### 为什么
- 新建一个原型站，用来验证一个想法
### 下一步
- 把 data/content.json 的占位文案换成真实内容
