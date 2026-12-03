# 迭代记录 — 短剧开源 Skill：上线两月 5000 星，拿到一笔四位数赞助

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 title 长达 32 字，浏览器标签与搜索结果会被截断（证据：site.json → "title": "短剧开源 Skill：上线两月 5000 星，拿到一笔四位数赞助"）
2. layout.php 缺少 og:title、og:description、og:type、favicon 与 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 中仅有 charset、viewport、title、description、stylesheet）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php 底部 → <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题 32 字超出浏览器标签与搜索摘要的安全展示长度，精简后保留全部关键数据点且不超过 28 字）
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

## v0.3.0 · 2026-12-02 · 内容升级：金句 / 多维解读 / 今日清单
### 改了什么
- takeaways 后新增金句区（cards id=quotes，3 张原文一字不差引用）
- 原文块后新增 media-guide（原推 GitHub 链接与数据截图导览）与三个 interpret 块：因果链 callout（对照 Hytidel「skills 当内容不当产品」）、赞助收入结构 richtext、短剧环节切法 steps
- source 前新增今日清单（checklist id=checklist，5 条可执行动作）
- 新增 720x405 深色打板风封面 assets/img/cover.svg（五步环 + 5k star），hero 增加 cover / cover_alt
### 为什么
- 原推只有几行，页面质量靠解读区撑起；读者需要可引用的金句、可核验的边界说明与看完即做的动作
### 下一步
- 作者若披露赞助明细（一次性/持续、来源），回填修正解读二；视反馈决定是否把因果链做成独立图解页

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
