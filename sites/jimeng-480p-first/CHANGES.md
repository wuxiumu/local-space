# 迭代记录 — 即梦样片模式实测：480P 反复抽卡、正片原生升清 1080P，省 66%

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 title 长达 37 字，浏览器标签与搜索结果会被截断（证据：site.json "title": "即梦样片模式实测：480P 反复抽卡、正片原生升清 1080P，省 66%"）
2. layout.php 缺少 favicon、Open Graph 及 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <meta name="description"...> 之后直接是 <link rel="stylesheet"...>）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题 37 字超出浏览器标签与搜索展示安全长度，精简后保留核心卖点且不改变原意）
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
- content.json：takeaways 后新增金句 cards（6 张，引文一字不差摘自原文）；原文块后、source 前新增「原推媒体导览」richtext（original）与成本账重算 callout、适用边界、利益相关提醒三个 interpret 块，及「今日清单」checklist（7 条）
- 新增 720×405 深色胶片风封面 assets/img/cover.svg，hero 配 cover / cover_alt；site.json 版本升到 0.3.0
### 为什么
- v0.2.0 只有原文搬运，读者难快速抓住金句、成本逻辑与适用边界；补多维解读降低推广向内容的信息偏差，媒体导览说明原推大量视频/对比图的去向
### 下一步
- X CDN 本机不可达，可考虑抓取对比图落地 data/media；按读者反馈调整清单条目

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
