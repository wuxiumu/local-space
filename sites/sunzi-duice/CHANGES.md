# 迭代记录 — 孙子兵法：对策

## v0.2.0 · 2026-12-03 · 十五策深度解读首版上线：原文留档 + 交互话术速查 + 慎用红线
### 改了什么
- 完整留档用户提供的十五条对策纯 Markdown 原文至 `data/original.md`，新增 `views/blocks/markdown.php` 排版视图 / MD 源码切换与 `api/raw.php` 一键复制接口
- 新增竹简墨金风主题（宣纸底 + 墨字 + 朱砂印）：自制 `assets/img/cover.svg`（含印章、竹简纹、四象限速览卡）与 `assets/img/favicon.svg`
- 新增 `data/tactics.json` 与 `views/blocks/tactics.php`：15 条对策逐条拆解博弈机制（含《孙子兵法》成句映照）、按「平静、不撕破脸、可当众说」标准打磨的可复制实战话术与每条慎用边界；支持公开破暗算 / 立规明边界 / 借力反制 / 冷处止损四类筛选与关键词搜索
- 深评层原创内容：总纲「致人而不致于人」三夺框架、四象限速览、新手三步升阶路线（先不接话 → 再立规矩 → 最后公开与止损）、四条慎用红线（故意/无意过滤、亲密关系降级、证据先行、赢在平静）、今日边界自检清单
- 站点状态置为 live，导航直达十五策速查与原文对照

### 为什么
- 把碎片化的「人际反制清单」升级为可检索、可复用、可自省的策论速查站：既有逐字原文留档，又有克制负责任的深度解读

### 下一步
- 根据实际使用反馈补充更多职场场景话术变体，或增加「对策速配」小测试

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
