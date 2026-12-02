# 迭代记录 — 一张对标图 + 一段广告词，让 Muse 直接出带货视频

## v1.0.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 desc 写死「10 个坑」且结尾无标点，内容增长后失真且搜索摘要观感差（证据：site.json "desc": "X 长文实测拆解：AI 猫主播 30 秒带货视频的两条制作路线（多 AI 调度 vs Muse 单干）、10 个坑与全套可复制提示词"）
2. layout.php 缺少 og:title、og:description、og:type、favicon 和 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <meta name="description" content="<?= h((string)($site['desc'] ?? '')) ?>">
<link rel="stylesheet"）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原 desc 写死「10 个坑」数量会随内容迭代失真，且末尾缺句号影响搜索引擎摘要截取）
- site.json：按审计问题修补
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v1.0.0 · 2026-12-02 · 按 X 长文实测重排成可交互手册
### 改了什么
- 用新标准脚本 `scripts/fetch_link.sh` 抓取原文（大宇 @Kainative 的 X 长文），原始响应留档 `data/raw/tweet.json`，提取稿 `data/raw/article.md`
- `data/content.json` 全量重排：TL;DR / 5 个问题 / 两条路线 / 路线 A 七步（含 15 段原文提示词与命令）/ 路线 B 实测 / 10 个坑 / 对比选型 / ai-dispatch skill / 三套模板 / 来源声明 / 留言
- 新增内容块渲染器：`code`（代码/提示词块，带字数与一键复制）、`table`（分工·规格·对比）、`pits`（现象/原因/解决 + 状态标签的踩坑清单）
- 主题换成「剪辑棚」暗色 + 皇冠金（`assets/css/site.css`），封面与两张实测配图本地化到 `assets/img/`
### 为什么
- 原文是线性长文，提示词和命令散在正文里难复制；重排成手册后每一步可以按锚点直达、提示词一键复制、坑可以按状态扫一眼
- 顺带把「X 链接 → 站点」的抓取通道固化下来，避免以后同类需求结果随机
### 下一步
- 视留言反馈决定是否补路线 B 的成片样片；原文内嵌的一条视频未提供直链，暂以原文回链代替

## v0.1.0 · 2026-12-02 · 初始化脚手架
### 改了什么
- 由 `bash scripts/new_site.sh` 从 `sites/_template/` 复制生成
### 为什么
- 新建一个原型站，用来验证一个想法
### 下一步
- 把 data/content.json 的占位文案换成真实内容
