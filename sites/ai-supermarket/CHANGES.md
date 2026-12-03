# 迭代记录 — 不开发大模型，也能年入过亿？「AI超市」——AI行业的蜜雪冰城

## v0.2.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 title 31字、desc 125字均超长，浏览器标签与搜索摘要会被截断（证据：site.json "title": "不开发大模型，也能年入过亿？「AI超市」——AI行业的蜜雪冰城" / "desc": "MX狗哥 @RachidSettas 的饭局转述：把现成 AI 工具按行业打包上架卖给本地老板……多维解读。"）
2. layout.php 缺少 og:title/og:description/og:type、favicon 与 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 中仅有 charset、viewport、title、description、stylesheet）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php 倒数第三行 <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题31字、描述125字均超出建议上限，浏览器标签与搜索结果会被截断；精简后保留核心比喻与三层漏斗要点）
- site.json：按审计问题修补
- site.json：按审计问题修补
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.2.0 · 2026-12-02 · 五件套内容：金句 / 多维解读 / 今日清单 / 图解封面
### 改了什么
- `data/content.json`：takeaways 5 卡；`quotes` 金句 7 张（逐字校验通过，与 data/raw/article.md 一致）；原文层按叙事切成 sec-1…sec-9 九节（段落逐字、只加编辑分节标题）
- 新增 4 个 origin=interpret 解读块：`logic-map`（四层动作=获客/利润/年金/杠杆的机制拆解）、`data-check`（数字全为二转述的源流盘查 + 定价可验算 + 收藏>赞的快照信号）、`boundary`（模式成立的三个隐含假设与适合/不适合）、`risks`（总部合规/加盟商上游依赖/客户续费信任/货架商品贬值四方利益相关）
- `checklist` 今日清单 6 条（全部由原文动作导出）；新增手绘 `assets/img/cover.svg`（720×405，三层货架+连锁复制图解）并挂到 hero
- `site.json` → 0.2.0
### 为什么
- 转载型五件套要求：图文、金句、清单、≥3 维解读、来源反馈一次做齐；原文「一个多亿/月千万」是饭局转述，需显式可信度标注，避免照抄数字
- 修正：favicon 引用改为 proto_url+assets/img 实际文件（原补丁路径 404）

### 下一步
- 观察反馈区是否有人补充该模式的真实案例（正/反）；可加 compare 块对比蜜雪供应链与第三方 API 供应链的护城河差异

## v0.1.0 · 2026-12-02 · 接入原推并留档
### 改了什么
- 按 AI.md 标准用 `scripts/fetch_link.sh` 抓取 https://x.com/RachidSettas/status/2127705000004424107（api.fxtwitter.com 通道），留档 `data/raw/tweet.json` + `data/raw/article.md`
- 以 `_template` 脚手架建包：双层视图 home、十个内容块渲染器、like/feedback 接口
### 为什么
- 把「AI超市=AI 行业蜜雪冰城」这条爆款长推做成可复核、可执行的解读站，并自动进 ai-intel-hub 合集（kicker=案例拆解，属已知分组）
### 下一步
- 补金句与多维解读（见 v0.2.0）
