# 迭代记录 — Jarvis：闲鱼已卖出 3000+ 条 AI 视频——先接小单，别先交钱学

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json title 38字过长，浏览器标签与搜索结果会被截断（证据：site.json "title": "Jarvis：闲鱼已卖出 3000+ 条 AI 视频——先接小单，别先交钱学"）
2. layout.php 缺少 og:title、og:description、og:type、favicon 与 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <meta name="description"...> 之后直接是 <link rel="stylesheet"...>，无任何 Open Graph 或 favicon 标签）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题38字超出浏览器标签与搜索展示安全长度，精简至24字保留核心数据与观点）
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
- data/content.json 新增金句区（cards，3 条原文金句一字不差）
- 原文块后新增 3 个 origin=interpret 多维解读块：按秒定价的商业模式（串 kling 真实成本 3–5 倍、img2video 先锁脸）、「3000 条」与「+157%」的数据卫生、「别先交钱学」的信息市场逻辑（与 yinlrr 站观察互证）；source 前新增今日清单 checklist（4 条）
- 新增 assets/img/cover.svg（720x405 深色行情板：¥几十—¥300/秒 价格带 + 3000+ 条 / +157% 数据牌），hero 引用 cover/cover_alt；site.json version → 0.3.0
### 为什么
- 原推只有四行短内容，留档需要补可复用的解读与可执行动作，并与本站网的实测、案例站互证；转述数据统一标注「报道数据，未核实」
### 下一步
- 找到报道原始出处后回填数据口径；今日清单跑一遍后补真实挂牌价样本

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
