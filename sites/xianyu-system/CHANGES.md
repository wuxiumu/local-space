# 迭代记录 — 闲鱼5年：月赚3000到月入18000，一个人顶一家公司

## v0.2.2 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. layout.php 缺少 og:title、og:description、theme-color 及 favicon，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 title 与 description meta，无 og 标签、theme-color 或 link[rel=icon]）
2. site.js 同步加载阻塞首屏渲染（证据：views/layout.php 倒数第3行：<script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）
3. source.php 中作者头像 img 的 alt 为空字符串，无障碍审计会报缺失替代文本（证据：views/blocks/source.php 第12行：<img src="..." alt="">）

### 改了什么
- site.json 文案：title/desc 更新（bl 审计建议）
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补
- views/blocks/source.php：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.2.1 · 2026-12-02 · 自动生成信息图封面
### 改了什么
- 新增 assets/img/infographic.svg（分类 + 标题 + 核心要点 + 平台数据快照），回填 hero.cover
### 为什么
- 合集导航与信息流需要每站有图文封面；X 图片 CDN 不可达，用站内信息图替代
- 修正：favicon 引用改为 proto_url+assets/img 实际文件（原补丁路径 404）

### 下一步
- 需要更精致的视觉时可人工重绘本图

## v0.2.0 · 2026-12-02 · 上线：长文全文转写 + 闲鱼黄主题
### 改了什么
- data/content.json 换成《闲鱼5年：月赚3000到月入18000》拆解长文的完整结构：结论 / 导读 / 数据速览 / 四类高客单选品 / 三块流程与测品循环 / 标价踩坑 / 话术三招 / 低价引流三法可抄与别抄 / 收入拆开看（能佐证 vs 原文没有）/ 复制三关 / 核心观点 / 本站摘记 / 自查清单 / 核实记录 / 来源 / 留言反馈；每块按转述或解读标 `origin`
- 新增 views/blocks/stats.php（数据速览大数字块）+ 对应 CSS；views/blocks/source.php 的原始留底路径改为读 source.json 的 `raw` 字段
- 新增 data/source.json（@btc5767 发布与抓取信息、互动数据快照、声明）与 data/raw/article.md（长文全文留底）
- assets/css/site.css 追加「闲鱼黄 · 暖沙」主题覆盖（:root 变量 + 标签/按钮配色）
- site.json：补导航锚点、desc、source；版本 0.2.0
### 为什么
- 把 X 上的拆解长文做成可导航、带证据边界的在线版；数字全部标注「作者自述/未核实」，引流红线（哪招可抄哪招别抄）单独立块
### 下一步
- 可补做原帖提到的「数据卡」本地版插图（hero cover / gallery）
- 观察反馈区留言，决定是否加「新手第一周 SOP」步骤页

## v0.1.0 · 2026-12-02 · 初始化脚手架
### 改了什么
- 由 `bash scripts/new_site.sh` 从 `sites/_template/` 复制生成
### 为什么
- 新建一个原型站，用来验证一个想法
### 下一步
- 把 data/content.json 的占位文案换成真实内容
