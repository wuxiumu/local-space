# 迭代记录 — 保持独立思考

## v0.2.2 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 desc 写死了「8 条铁律」，内容增长后会失真且结尾缺标点（证据：site.json desc 字段："...监督悖论与 8 条铁律"）
2. layout.php 缺少 og:title、og:description、og:type、favicon 和 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 charset、viewport、title、description、css 和 proto_head_tags）
3. layout.php 底部同步加载 site.js 阻塞页面渲染（证据：views/layout.php 末行：<script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原 desc 写死「8 条」会随内容迭代失真，且末尾缺句号影响搜索摘要观感）
- site.json：按审计问题修补
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.2.1 · 2026-12-02 · 自动生成信息图封面
### 改了什么
- 新增 assets/img/infographic.svg（分类 + 标题 + 核心要点 + 平台数据快照），回填 hero.cover
### 为什么
- 合集导航与信息流需要每站有图文封面；X 图片 CDN 不可达，用站内信息图替代
### 下一步
- 需要更精致的视觉时可人工重绘本图

## v0.2.0 · 2026-12-02 · 内容与视觉设计完成：Addy Osmani 长文中文精读站
### 改了什么
- data/content.json：把 Addy Osmani《当 Agent 包揽了脏活累活，人要怎么保住独立思考的能力？》中文翻译（Chris @ChrisHKAI）整理成 21 个内容块：导读、认知投降光谱、回车前 6 问、验证闭环、编排税、意图债、监督悖论、术语卡、保命习惯清单、8 条铁律、结尾金句
- data/source.json：来源声明（原文作者 / 译者 / 推文数据快照 / 抓取信息）；推文原始响应留档 data/raw/tweet.json
- 新增自定义块：spectrum（三段光谱点击切换）、qa（6 问手风琴）、terms（术语卡网格）、pullquote（金句大字引用，含结尾三行）、rules（8 条铁律网格）；checklist 加 suffix 文案、source 加原文作者行
- assets/css/site.css：「学习笔记」主题——暖纸底色 + 墨色正文 + 红笔重点 + 荧光笔高亮（**加粗** 渲染成荧光笔效果），标题宋体衬线；layout 加阅读进度条
- assets/js/site.js：阅读进度、光谱切换、手风琴（同时只开一个）、习惯清单 localStorage、点赞留言、导航滚动高亮
- site.json：导航加 7 个章节锚点，版本 0.2.0，状态 live
- 删除没用到的模板块（cards / compare / gallery / prompt / steps）
### 为什么
- 用户提供推文链接，要求据此设计一个站点；文章是长篇硬核干货，适合做成带交互的中文精读站，把「光谱 / 6 问 / 术语 / 铁律」做成可交互组件帮助消化
- pbs.twimg.com 在当前网络不可达，封面与头像下载失败，改为纯排版设计（无图片依赖）
### 下一步
- 网络可达时补 data/media/ 封面图与译者头像（source.json 已预留 avatar 字段渲染逻辑）
- 视需要增加深色模式

## v0.1.0 · 2026-12-02 · 初始化脚手架
### 改了什么
- 由 `bash scripts/new_site.sh` 从 `sites/_template/` 复制生成
### 为什么
- 新建一个原型站，用来验证一个想法
### 下一步
- 把 data/content.json 的占位文案换成真实内容
