# 迭代记录 — 卖 Skills 是风口还是天坑？正确姿势：开源引流，卖服务卖结果

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json title 33字过长，浏览器标签与搜索结果会被截断（证据：site.json "title": "卖 Skills 是风口还是天坑？正确姿势：开源引流，卖服务卖结果"）
2. layout.php 缺少 og:title/og:description、favicon、theme-color，且 site.js 同步加载阻塞渲染（证据：views/layout.php <head> 内无 og 标签与 favicon；<script src="..."></script> 无 defer）
3. data/content.json 引用了不存在的站内资源 img/cover.svg（证据：data/content.json "cover": "img/cover.svg"（站点 assets 下无此文件））

### 改了什么
- site.json 文案：title/desc 更新（原标题33字超出浏览器标签与搜索展示安全线，精简后保留核心论点且不改变原意）
- site.json：按审计问题修补
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补
- data/content.json：按审计问题修补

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
- takeaways 后新增 cards 块 `quotes`（金句 6 张，quote 原文一字不差）；sec-2 后新增 `media-guide` 简述原推配图
- 原文块后、source 前新增 3 个 origin=interpret 块：`logic-map`（论证结构推理链 + 最强/最弱一环）、`counterpoint`（反方视角：内容分发前提、渠道尚在变化、作者咨询立场）、`case-check`（对照本站生态 eternityspring 短剧 skill 赞助、khazix AIHOT 9000 星）；再加 `checklist`（今日清单 6 条）
- 新增 720x405 深色封面 `assets/img/cover.svg`（卖服务/卖结果/裸卖 Skill 三几何对照），hero 加 cover/cover_alt；site.json → 0.3.0
### 为什么
- v0.2 只有原文转述：补「先读金句、再读论证、最后动手」的阅读层，把转载站升级成可复核、可执行的解读站
### 下一步
- 观察反馈区是否有人对「反方视角」有异议；需要时可加 compare 块细化三种生意对照表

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

### 回滚修正
- 回滚：删除 hero.cover 的补丁系误判（assets/img/cover.svg 实际存在），已恢复原引用
