# 迭代记录 — nana 的 AI 自媒体复盘

## v0.2.2 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. layout.php 缺少 Open Graph 标签、favicon 与 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 charset/viewport/title/description/stylesheet，无 og: 或 link[rel=icon]）
2. site.js 同步加载阻塞首屏渲染，且文件注释误写为「穿搭衣影解读站交互」与本站内容不符（证据：views/layout.php <script src="..."></script>；assets/js/site.js 第2行 // 穿搭衣影解读站交互…）
3. data/content.json 中 gallery 图片对象缺 alt 文本（无障碍/SEO），如 result-shots 块 5 张图均只有 title/caption（证据：data/content.json "items": [{"src": "img/HYccfHwbUAAS8dj.jpg", "title": "10 月变现", "caption": "单月变现来到六位数"}, ...]）

### 改了什么
- site.json 文案：title/desc 更新（bl 审计建议）
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补
- assets/js/site.js：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.2.1 · 2026-12-02 · 修复资源路径并补全图片留档
### 改了什么
- `data/content.json` / `data/source.json` 里图片引用由 `assets/img/…` 改为 `img/…`：`proto_res()` 会自动补 `assets/` 前缀，原先拼出了 `assets/assets/` 双前缀导致破图
- 推文原图 25 张 + 作者头像经 `wsrv.nl` / `images.weserv.nl` 镜像逐张留档至 `assets/img/`（本机直连 pbs.twimg.com 不通；weserv 回源对部分图间歇 520，wsrv 通道稳定，单张 40~70 秒串行补齐）
- 补写站点 README（结构速览 / 维护约定 / 再抓取方法）
### 为什么
- 首页 banner 与合拍破圈等卡片图在页面上空缺，需要修复引用并把留档补全
### 下一步
- 作者续篇《Codex 四路线实操拆解》发布后跟进；如需外发跑 `scripts/export_site.sh`

## v0.2.0 · 2026-12-02 · 首版内容：X 长文结构化摘编站
### 改了什么
- 用 `scripts/fetch_link.sh`（fxtwitter 通道）抓取 https://x.com/nanayaya093/status/2127744693589156129 ，原始响应与提取稿留档在 `data/raw/`，来源元信息写入 `data/source.json`
- `data/content.json` 按原文五大章节做成摘编块：成绩单（cards）/ 三层原因（cards+callout）/ 工业化流水线（steps+checklist）/ Codex 剪辑四路线对比（cards+steps）/ 商业真相与组队（cards+flow）+ 金句卡与反馈区
- 推文原图 25 张经 images.weserv.nl 镜像下载至 `assets/img/`（pbs.twimg.com 本机直连不通）
- 主题换为纸感暖调 + 深松绿（`assets/css/site.css` :root 变量）
- `site.json` 补导航锚点、来源信息与状态 live
### 为什么
- 把一篇信息密度很高的长文复盘变成可扫读、可查环节、带来源留档的站点
### 下一步
- 作者预告的「四条路线实操拆解」发布后跟进为独立章节
- 视需要补一版移动端图片懒加载与导出包（export_site.sh）

## v0.1.0 · 2026-12-02 · 初始化脚手架
### 改了什么
- 由 `bash scripts/new_site.sh` 从 `sites/_template/` 复制生成
### 为什么
- 新建一个原型站，用来验证一个想法
### 下一步
- 把 data/content.json 的占位文案换成真实内容
