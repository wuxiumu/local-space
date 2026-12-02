# 迭代记录 — 图转视频商单：生成不难，难的是先锁脸 → 锁服装材质 → 再谈运镜

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 与 content.json 的 title 长达33字，浏览器标签和搜索结果会被截断（证据：site.json "title": "图转视频商单：生成不难，难的是先锁脸 → 锁服装材质 → 再谈运镜"；content.json hero.title 同）
2. layout.php 缺少 og:title、og:description、theme-color 及 favicon，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 charset、viewport、title、description、css）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php 底部 <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题33字超出浏览器标签与搜索展示安全长度，精简后保留全部核心信息；desc微调去掉内部术语感，更贴合公开传播。）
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

## v0.3.1 · 2026-12-02 · 金句复核：逐字对齐原文
### 改了什么
- 复检发现金句区个别引文存在跨行拼接/引号样式改动，已替换为与 data/raw/article.md 逐字一致的原文行
### 为什么
- 金句必须一字不差；允许的仅是「保留原标点、压平换行」的展示性处理
### 下一步
- 跨段引用拆成多张卡，不做句子拼接

## v0.3.0 · 2026-12-02 · 内容升级：金句 / 多维解读 / 今日清单
### 改了什么
- 新增金句区 cards（quotes，origin=original，3 张原文金句）
- 原文块后新增 3 个解读块：callout「顺序即成本」（一致性是乘法，与姊妹站 kling-true-cost 抽卡成本互证）、richtext「Demo 与商单的鸿沟」（把一致性写进报价条款）、richtext「证据边界」（小号引子帖、检查表尚未给出）
- 新增 checklist「今日清单」（5 条可勾选）；新增 720x405 深色摄影棚风封面 assets/img/cover.svg 并接入 hero
### 为什么
- 原推很短、价值密度靠解读补：补齐原理、接单操作与可信度边界三层视角，并给读者可立即执行的动作
### 下一步
- 等作者按最高票补出检查表后回填对照；视反馈决定是否补真实案例数据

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
