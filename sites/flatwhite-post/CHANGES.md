# 迭代记录 — 邻居姐姐的 39 元生意：把小孩涂鸦做成动画，每晚两小时月入 5000

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json title 35字过长，浏览器标签与搜索结果会被截断（证据：site.json "title": "邻居姐姐的 39 元生意：把小孩涂鸦做成动画，每晚两小时月入 5000"）
2. layout.php 缺少 og:title/og:type/og:description、favicon 及 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <meta name="description"...> 之后直接 <link rel="stylesheet"...>，无任何 og 或 icon 标签）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题35字超出浏览器标签展示上限，精简至22字保留核心数字与动作；原desc无误保留）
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
- `data/content.json`：takeaways 后新增 `quotes` 金句卡片区（origin=original，3 条原文一字不差）；原文 `sec-1` 后、`source` 前新增三个解读块——`model` 生意模型拆解（callout.flow：情感刚需 × 低客单 × 季节脉冲 × 极低边际成本，「情绪价值 + AI 代工」最小可行单元，与 jarvist 站报道方向互证但不互成证据）、`insight` 「要的就是歪的」反美化产品洞察（本站推演，已注明）、`evidence` 证据边界（故事无法核实、数字无截图、账未算）；随后新增 `checklist` 今日清单 4 条；hero 挂上新封面
- `assets/img/cover.svg`：新增 720x405 蜡笔涂鸦风封面（歪扭小猫 + 播放键 +「把涂鸦变成动画 · 39 元一个」）
- `site.json`：version → 0.3.0（updated 保持 2026-12-02）
### 为什么
- 原文只有三行轶事，留档站的价值在解读区：把可复用的模式、可迁移的洞察、该存疑的部分分层写清，全部标 origin=interpret，不核实的故事不写成事实
### 下一步
- 若能拿到可核实的同类案例数据再回填；观察「反美化」约束能否沉淀成通用 prompt 模板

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
