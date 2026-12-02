# 迭代记录 — Rion Wu：接上 AgentKey 后，Codex「查到了」闲鱼最火的 10 个虚拟商品

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 title 长达 46 字且含写死的「10 个」，浏览器标签会被截断且内容增长后失真（证据：site.json → "title": "Rion Wu：接上 AgentKey 后，Codex「查到了」闲鱼最火的 10 个虚拟商品"）
2. layout.php 缺少 og:title、og:description、og:type、favicon 与 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 charset、viewport、title、description、css 和 proto_head_tags）
3. layout.php 底部 site.js 同步加载阻塞渲染（证据：views/layout.php → <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题 46 字过长且含写死数字「10 个」，缩短后避免截断并防止内容更新后失真）
- site.json：按审计问题修补
- data/content.json：按审计问题修补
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
- takeaways 后新增金句区（cards id=quotes，origin=original，4 张，引句照抄原文，desc 点破文案技巧）
- 原文块后新增三个 origin=interpret 解读块：软文结构解剖（steps）、真需求与营销话术之辨（richtext，含 thread 下半未抓取的说明）、数据快照读法（callout）；source 前新增今日清单（checklist id=checklist，5 条防御性甄别动作）
- 新增 720×405 深色档案风封面 assets/img/cover.svg（带「AD/推广留档」印章），hero 增加 cover/cover_alt；site.json 版本升至 0.3.0
### 为什么
- 站点定位为「不相关·留档」：原文一字不动保留，叠加本站审视口径的解读，帮读者学文案套路而非被转化，不做产品推荐
### 下一步
- thread 下半部分（教程与免费试用入口）若可补抓再留档；如后续出现独立核实或反例，再增对照内容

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
