# 迭代记录 — 闲鱼 AI 服务首单：门店海报拆成 39 元体验单、99 元套图、299 元月包

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 title 长达 40 字，浏览器标签和搜索结果会被截断（证据：site.json "title": "闲鱼 AI 服务首单：门店海报拆成 39 元体验单、99 元套图、299 元月包"）
2. layout.php 缺少 og:title、og:description、og:type、favicon 及 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 会 404（证据：views/layout.php <head> 内仅有 charset、viewport、title、description 和 css link）
3. site.js 同步加载阻塞页面渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题40字过长会被截断，新标题22字保留核心信息；原desc含内部术语但信息密度高，微调标点使其更紧凑）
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
- `data/content.json`：takeaways 后新增金句 cards（6 张，quote 一字未改）；原文块后、source 前新增 3 个 origin=interpret 解读块（定价心理阶梯 callout、交付 SOP 可迁移性、风险面补充提醒）与「今日清单：7 天验证首单」checklist（7 条）；新增 media-guide 节说明原文仅 1 张封面图及留档链接；hero 加 cover/cover_alt
- 新增 `assets/img/cover.svg`：720×405 深色暖调封面，39/99/299 三档价格阶梯图形 +「24 小时 · 3 张 · 首单」
- `site.json` version → 0.3.0
### 为什么
- 原文块只解决「作者说了什么」；读者还需要金句层、可执行的今日动作，以及站在作者之外的解读层（定价逻辑、方法迁移、数据口径与授权链条风险）
- 解读一律标 origin=interpret，未新增任何数字；981.6 万笔、897 元明确注明系作者引自报道、本站未核实
### 下一步
- X 图片 CDN 恢复可达后替换真实封面截图；根据 feedback 决定是否补「低价冲量 vs 三档法」对比卡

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
