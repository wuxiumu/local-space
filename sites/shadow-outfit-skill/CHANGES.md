# 迭代记录 — 穿搭衣影：影子穿搭图 Skill 解读

## v0.1.2 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. layout.php 缺少 og:title、og:description、favicon 与 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 title 和 description meta，无 open graph 标签、无 favicon link、无 theme-color）
2. site.js 同步加载阻塞首屏渲染（证据：views/layout.php 末尾 <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）
3. data/content.json gallery 三张图片对象缺 alt 文本，无障碍与 SEO 受损（证据：data/content.json blocks id=cases 的 items 数组中三个对象仅有 src/title/caption，无 alt 字段）

### 改了什么
- site.json 文案：title/desc 更新（原 desc 结尾无标点，搜索摘要观感差；补句号即可）
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补
- data/content.json：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.1.1 · 2026-12-02 · 自动生成信息图封面
### 改了什么
- 新增 assets/img/infographic.svg（分类 + 标题 + 核心要点 + 平台数据快照），回填 hero.cover
### 为什么
- 合集导航与信息流需要每站有图文封面；X 图片 CDN 不可达，用站内信息图替代
- 修正：favicon 引用改为 proto_url+assets/img 实际文件（原补丁路径 404）

- 附带修复：data/source.json 的 author.avatar 指向从未抓取的 media/avatar.jpg（404），已删除引用

### 下一步
- 需要更精致的视觉时可人工重绘本图

## v0.1.0 · 2026-12-01 · 初版解读站
### 改了什么
- 基于原型站框架（`sites/` 目录包）搭起单页解读站：Hero、一句话拆解、效果对比滑块、用法步骤、三组示例、完整提示词、提示词拆解、验收清单、可迁移写法、来源声明、反馈
- 素材入包：原文 1 张封面 + 3 张对比拼图，拼图裁成「原照 / 成图」各 3 张；提示词原文导出为 `data/prompt.md`；原始抓取快照留在 `data/raw/tweet.json`
- 三个接口：`api/prompt`（读提示词）、`api/like`（点赞计数）、`api/feedback`（留言）
### 为什么
- 先把「一篇推文 → 一个可交互解读页」这条路跑通，验证目录包 / 数据 / 模板 / 接口 / 迭代记录的分工是否顺手
### 下一步
- 在手机上过一遍对比滑块和验收清单的交互手感
- 考虑给「提示词拆解」加「点卡片高亮提示词对应段落」的联动
- 后续把同一套框架复用成提示词站（type: prompts）
