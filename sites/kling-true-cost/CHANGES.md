# 迭代记录 — 可灵/即梦实测第 1 期：一条 30 秒成片账面 2-5 美元，真实成本翻 3-5 倍

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 与 content.json 的 title 长达 43 字，浏览器标签和搜索结果会被截断（证据：site.json "title": "可灵/即梦实测第 1 期：一条 30 秒成片账面 2-5 美元，真实成本翻 3-5 倍"；data/content.json hero.title 同）
2. layout.php 缺少 og:title、og:description、og:type、favicon、theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 charset、viewport、title、description、stylesheet）
3. site.js 同步加载阻塞页面渲染（证据：views/layout.php 倒数第 3 行 <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题 43 字超出浏览器标签与搜索引擎展示上限，精简后保留站点名与核心结论）
- site.json：按审计问题修补
- data/content.json：按审计问题修补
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
- takeaways 后新增金句区 cards（id=quotes，origin=original，6 张，quote 一字不差取自原文）
- 原文块后、source 前新增 3 个 origin=interpret 解读块（账面价 vs 真实价 / 定价参照系 / 「免费测试」的隐性门槛）与今日清单 checklist（id=checklist，7 条）
- 新增 720x405 深色账本风封面 assets/img/cover.svg，hero 增加 cover/cover_alt；site.json version→0.3.0、updated→2026-12-02
### 为什么
- 原站只有原文转述，缺可扫读的金句与延伸解读；把「抽卡倍数」换算成真实成本公式，并给出当天可执行的动作清单
### 下一步
- 作者后续实测期沿用此结构；封面 $6–25 为基于原文数字的换算值，如获作者原始账目可替换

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
