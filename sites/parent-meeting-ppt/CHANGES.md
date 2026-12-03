# 迭代记录

## v0.1.2 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. layout.php 缺少 og:title、og:description、og:type、favicon 与 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 title 和 description meta，无 open graph 标签、无 favicon link、无 theme-color meta）
2. site.js 同步加载阻塞首屏渲染，且文件首行注释误写为「穿搭衣影解读站」与本站家长会 PPT 主题不符（证据：views/layout.php 第53行 <script src="..."></script>；assets/js/site.js 第1行 // 穿搭衣影解读站交互）
3. data/content.json gallery 图片对象缺 alt 文本（无障碍），且 site.json title「3 万份」与正文实际数字「3.1 万份」不一致（证据：data/content.json what-evidence items 如 {"src":"media/profile-6695-fans.jpg","caption":"作者主页：6,695 粉"} 无 alt 字段；site.json title 写「3 万份」而 hero.title 及 cards 均写「3.1 万份」）

### 改了什么
- site.json 文案：title/desc 更新（原标题写 3 万份，但正文 hero.title、cards 数据均为 3.1 万份，需统一数字避免内容不一致）
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补
- assets/js/site.js：按审计问题修补
- data/content.json：按审计问题修补
- site.json：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.1.1 · 2026-12-02 · 自动生成信息图封面
### 改了什么
- 新增 assets/img/infographic.svg（分类 + 标题 + 核心要点 + 平台数据快照），回填 hero.cover
### 为什么
- 合集导航与信息流需要每站有图文封面；X 图片 CDN 不可达，用站内信息图替代
- 修正：favicon 引用改为 assets/img 实际文件（原补丁路径 404）

### 下一步
- 需要更精致的视觉时可人工重绘本图

## v0.1.0 · 2026-12-02 · 首版：家长会 PPT 案例拆解站

- **改了什么**：按 X 长文《一份 9 块 9 的家长会 PPT 卖了 3 万份！变现80W！》搭建整站——hero + 关键数字 cards、卖什么 / 三爆点 steps、新增 `timeline` 块展示全年校历节奏、赛道机会 cards、AI 复刻 steps + `prompt.md`（新增 `api/prompt` 支持一键复制）、行动 checklist、source / feedback；下载原文 24 张配图到 `data/media/`，原始响应存 `data/raw/tweet.json`；主题换成文章里那套 PPT 的风格：浅纸水彩底、深蓝标题、橙色圆点序号。
- **为什么**：把一篇线性长文变成可扫读、可查证（带店铺截图证据）、可照做（提示词复制 + 行动清单）的案例拆解页。
- **下一步**：作者头像 CDN 拉不通，source 块暂缺头像；`market-evidence` 里两张无说明截图（market-teachers / category-products）的 caption 是我按上下文推断的，需要人工复核；可考虑把「两周 27 篇」做成图表。
