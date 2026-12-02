# 迭代记录 — AI 管理学

## v0.1.3 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 desc 写死「3000 个 Agent」，内容增长后数字会失真（证据：site.json desc 字段："当一个人能指挥 3000 个 Agent，瓶颈不再是智能，而是驾驭智能的人。"）
2. layout.php 缺少 og:title、og:description、og:type、favicon 与 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 charset、viewport、title、description、stylesheet）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php 末行：<script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原 desc 写死「3000 个」具体数字，站点内容迭代后容易失真，改为泛指更稳健）
- site.json：按审计问题修补
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.1.1 · 2026-12-02 · 自动生成信息图封面
### 改了什么
- 新增 assets/img/infographic.svg（分类 + 标题 + 核心要点 + 平台数据快照），回填 hero.cover
### 为什么
- 合集导航与信息流需要每站有图文封面；X 图片 CDN 不可达，用站内信息图替代
### 下一步
- 需要更精致的视觉时可人工重绘本图

## v0.1.0 · 2026-12-02 · 初版：3000 Agent 指挥舱
### 改了什么
- 接入 X 长文《Prompt和Skill之后，我们可能都得学一点「AI管理学」》（数字生命卡兹克）：`fetch_link.sh` 走 fxtwitter 通道，原始响应与提取稿留档 `data/raw/`，来源快照写 `data/source.json`
- 首页结构：核心命题（callout）→ 3→3000 思想实验（fleet 点阵画布 + 规模切换）→ 六大能力（capabilities）→ 原文阅读地图（toc）→ 全文九节完整转载（richtext，origin=original，`scripts/build_ai_management.py` 从 article.md 生成）→ 金句墙（quotes）→ 六维自检（checklist）→ 落地五步（steps）→ 点赞留言 + 来源声明
- 主题改为深色「指挥舱」：衬线标题 + 等宽数据标注，琥珀指挥光对冷蓝 Agent 光点
- 新增自定义块视图 `fleet / capabilities / quotes / toc` 四个，交互脚本重写（点阵画布、无 JS 退化、reduced-motion 静态帧）
### 为什么
- 文章主旨是「人的注意力是新瓶颈」，首页直接用一片盯不过来的 Agent 点阵来传达，比封面图更贴题
- pbs.twimg.com 图片 CDN 在本机网络不可达，故不用外链图，走纯排版 + 画布方案
### 下一步
- 全文各节可加「本节一句话」导读（blocks 里加 gist 字段）
- fleet 画布考虑给每个点加随机任务色相，接近真实的「不同工种」
- 手机竖屏下点阵 aspect 调 4/3，看实际观感再微调
