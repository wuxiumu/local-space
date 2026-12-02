# 迭代记录 — 把一本书变成可调用的学习系统

## v0.1.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 desc 长达 127 字，超出社交分享与搜索引擎摘要建议的 40-110 字范围（证据：site.json desc 字段原文："Su @Sukiea1008 的 X 长文深度解读站：《纳瓦尔宝典》→ 证据层 → Skill → 学习地图 → Cloudflare Pages 的五层生产线。原文图文+视频逐字留档，附机制拆解、适用边界、风险与数据可信度解读、金句、提示词与今日清单。"）
2. layout.php 缺少 og:title、og:description、og:type、favicon 和 theme-color，导致社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 charset、viewport、title、description、stylesheet，无任何 Open Graph 或 favicon 标签）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php 倒数第 3 行：<script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原 desc 127 字偏长，含内部术语「提示词与今日清单」堆砌感重；精简至 85 字保留核心卖点，更利于搜索摘要与社交卡片展示）
- site.json：按审计问题修补
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.1.0 · 2026-12-02 · 首版：原文图文+视频留档 + 五维深度解读
### 改了什么
- 经 `scripts/fetch_link.sh`（fxtwitter 通道）抓取 @Sukiea1008 X 长文《读书不再是读完就完了》，原文逐字快照留档 `data/raw/`。
- 原推媒体 3 图 + 1 GIF 视频经系统代理下载并本地化到 `data/media/`；新增 `views/blocks/media.php` 单条媒体块，把开篇机制动画、学习地图双端图、词环轮盘图按原文位置嵌入「原推留档层」。
- `scripts/build_su_learning_map.py` 从 `article.md` 自动解析生成原文层（程序保证逐字，金句/段落均做子串校验）；解读层为本站手写：30 秒版 callout、机制拆解、三条常见路线、金句 8 张、适用边界 steps、风险与利益相关、数据快照与传播画像、媒体导览、提示词五段（`data/prompt.md`）、今日清单 7 项、来源与反馈。
- `hero.kicker` 定为「认知方法论」，自动进 ai-intel-hub 合集；封面用真实原推封面 `media/cover.jpg`。
### 为什么
- 用户要求：根据该推做深度解读，且原文保持图文+视频。AI.md 规则 16 原假设 X 图片 CDN 本机不可达、只能 SVG 图解卡；本次实测经系统代理（127.0.0.1:58309）可下载 pbs/video.twimg.com，遂直接本地化真实媒体。框架 MIME 白名单已含 mp4，无需改内核。
### 下一步
- 词环上架 Mac App Store 后可更新数据快照；如原推被编辑，重抓并 diff `data/raw/`。
- 可选：加「同一生产线换材料」实操页（交易主题跑一遍 Skill 生成）。
