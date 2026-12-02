# 迭代记录 — 折腾一年，自建 Agent 自动化中台：开源 AIHOT 拿到 9000 星

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 title 长达 38 字，浏览器标签与搜索结果会被截断（证据：site.json "title": "折腾一年，自建 Agent 自动化中台：开源 AIHOT 拿到 9000 星"）
2. layout.php 缺少 og:title、og:description、og:type、favicon 和 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 charset、viewport、title、description、css）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题 38 字超出浏览器标签与搜索展示安全长度（≤28 字），精简后保留核心关键词且不改变原意）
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
- `data/content.json`：takeaways 后新增金句 `cards`（quotes，6 张，quote 一字不差摘自原文并逐条校验）；sec-9 后新增 `media-guide`（原推媒体导览，列出架构图 / 流水线小镇视频 / CI 流程图 / 批奏折卡片等并给直链，注明 X CDN 本机打不开）；source 块前依次插入三个 `origin=interpret` 块——`callout`（arch-decode，事件→中台→Agent→CI→批奏折五段 flow 与各段瓶颈）、`cards`（transferable，可迁移 / 不可迁移与个人最小可行版本）、`steps`（costs-risks，成本风险五笔账 + 「数据口径」提示），再加 `checklist`（checklist，8 条今日可落地动作）；hero 增加 `cover: img/cover.svg` 与 `cover_alt`
- `assets/img/cover.svg`：新增 720x405 深色科技风封面卡，管线五节点示意 + 9000 star / 298 PR / 2 分钟三个关键数字，纯矢量无外部引用
- `site.json`：version → 0.3.0，updated → 2026-12-02
### 为什么
- 原站只有正文与摘要，读者抓不到金句、看不懂每段架构在防什么、也不知道今天从哪开始；X CDN 本机不可达，需要一张媒体导览告诉读者原推里有什么图、去哪看
- 三个解读维度均严格由原文推断，未新增事实；数字标明作者自述口径
### 下一步
- 观察金句卡与媒体导览的阅读反馈；需要时把「今日清单」进度接入 state/ 持久化，或补一张站内自绘的架构图镜像

## v0.2.0 · 2026-12-02 · 导入原推内容
### 改了什么
- `scripts/fetch_link.sh` 抓取并留档 data/raw/（api.fxtwitter.com）
- `scripts/build_x_site.py` 生成 data/source.json、data/content.json、data/prompt-*.md 与 api/prompt.php；site.json 换成正式标题与简介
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
