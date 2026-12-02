# 迭代记录 — AI 起号 7 步路线

## v0.1.3 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json desc 结尾无标点，搜索摘要观感差（证据：site.json "desc" 字段末尾："…4 平台声明入口"）
2. layout.php 缺少 og:title、og:description、theme-color 及 favicon，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 title 与 description meta，无 og 标签、无 favicon link）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php 底部：<script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（bl 审计建议）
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

## v0.1.0 · 2026-12-02 · 首个版本：推文长文 → 7 步路线解读站
### 改了什么
- 由 `bash scripts/new_site.sh` 从 `sites/_template/` 生成，随后整包定制
- 抓取路飞 @0xluffy_eth 2026-12-01 的 X 长文《AI 时代起号全攻略》全文（X 直连不可用，走 api.fxtwitter.com；快照留存 `data/raw/`）
- `views/home.php` 重写为五段版式：夜航 Hero → 平台红线三卡 + 分工两栏 → 7 步路线卡（内嵌 7 段可复制提示词）→ 5 条禁区 + 4 平台声明入口 → 尾部 checklist / source / feedback 标准块
- `assets/css/site.css` 换「夜航蓝 + 朱砂红」主题；`assets/js/site.js` 增加逐段复制提示词与步骤条高亮
- `data/content.json` 录入正文与提示词（镜像接口压平了换行，提示词按原文语义还原分段）
### 为什么
- 把一条只能读一遍的推文长文，变成可以边看边抄作业的交互式操作手册
### 下一步
- 提示词可按平台做变量预填（小红书 / 抖音 / 公众号三套默认值）
- 如原作者更新数字或平台规则，同步 data/content.json 并重记一笔
