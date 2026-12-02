# 迭代记录 — Opus 5.5 + Blender + Remotion：一个晚上跑通的动画工作室

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json title 42字过长，浏览器标签与搜索结果会被截断（证据：site.json "title": "Opus 5.5 + Blender + Remotion：一个晚上跑通的动画工作室"）
2. layout.php 缺少 favicon、og:title、og:description、og:type、theme-color 等 meta 标签（证据：views/layout.php <head> 内仅有 charset、viewport、title、description、stylesheet）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题42字超出浏览器标签与搜索展示限制，缩短至23字保留全部核心信息；补 favicon/OG/theme-color 解决社交分享无卡片与移动端地址栏配色缺失；script 加 defer 消除渲染阻塞。）
- site.json：按审计问题修补
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.4.0 · 2026-12-02 · 首页双层视图：默认解读层 + 原文对照
### 改了什么
- views/home.php 按 origin 拆「本站解读层 / 原推留档层」；吸顶分段按钮「本站解读 / 原文对照」，对照为左右双栏（窄屏堆叠），选择记忆在 localStorage
- assets 追加对应样式与脚本（模板同步升级）
### 为什么
- 默认呈现本站解读效果，一键即可左右核对原文，验证整理是否忠实
### 下一步
- 视需要按分节对齐左右两栏；考虑移动端横向滑动模式

## v0.3.0 · 2026-12-02 · 内容升级：金句 / 多维解读 / 今日清单
### 改了什么
- takeaways 后新增 cards 金句区（id=quotes，5 张卡，英文原句一字不差 + 中文译注点评）
- 原文块后新增 media-guide（引导去原推看 1080p 演示视频）与三个本站解读块：为什么「先写 brief」成立（richtext）、工程链路拆解（steps，五环节各标风险点）、适用边界（richtext + bullets）
- source 前新增 checklist 今日清单（6 条，均可由原文动作落地）；新增 720x405 深色线框封面 assets/img/cover.svg 并接入 hero
### 为什么
- 原站只有原文搬运，缺少可直接带走的方法与行动项；补齐金句、解读、清单三层，把「一晚一片」的链路风险与边界也讲清楚
### 下一步
- 视反馈把 steps 风险点扩成独立排查卡；封面可换真实成片截帧

## v0.2.0 · 2026-12-02 · 导入原推内容
### 改了什么
- `scripts/fetch_link.sh` 抓取并留档 data/raw/（api.fxtwitter.com）
- `scripts/build_x_site.py` 生成 data/source.json、data/content.json；site.json 换成正式标题与简介
### 为什么
- 把这条 X 内容做成独立可浏览、可反馈的原型站
### 下一步
- 人工核对分节与提示词全文；需要时补真实案例数据

## v0.1.0 · 2026-12-02 · 初始化脚手架
### 改了什么
- 由 `bash scripts/new_site.sh` 从 `sites/_template/` 复制生成
### 为什么
- 新建一个原型站，用来验证一个想法
### 下一步
- 把 data/content.json 的占位文案换成真实内容
