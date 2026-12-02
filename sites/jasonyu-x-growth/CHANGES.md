# 迭代记录 — 一年涨粉6.3万：X 上从起号到变现40万+的完整复盘

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. layout.php 缺少 og:title、og:description、og:type 等 Open Graph 标签，社交分享无卡片（证据：views/layout.php <head> 内仅有 title 和 description meta，无任何 og: 属性）
2. layout.php 无 favicon 链接导致浏览器请求 /favicon.ico 返回 404（证据：views/layout.php <head> 中无 <link rel="icon">）
3. site.js 同步加载阻塞页面渲染（证据：views/layout.php 倒数第3行 <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（bl 审计建议）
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
- `data/content.json`：takeaways 后新增 cards 块 `quotes`（6 条金句，quote 一字不差摘自原文）
- `data/content.json`：正文原文块之后、source 前新增 3 个 origin=interpret 解读块：`interp-mechanism`（callout，曝光→信任→转化→复利链条）、`interp-fit`（cards，适用边界）、`interp-risk`（steps，风险与水分），另新增 `checklist`（今日清单，8 条可勾选动作）
- `data/content.json`：hero 增加 `cover` / `cover_alt`，指向手绘封面卡 `assets/img/cover.svg`（720×405 深色数据卡，纯 SVG 无外部资源）
- `site.json`：version → 0.3.0
### 为什么
- 原版只有原文转录，读者难以快速抓住重点、也看不出这套打法的机制、边界与水分
- 金句给「值得记的原话」，解读区给「本站的判断」，清单把长文转成今天可执行的动作，与 origin 角标配合区分原文与解读
### 下一步
- 补真实案例数据或截图（原推 CDN 图本机不可达）；视反馈调整解读措辞与清单条目；确认后重新导出部署包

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
