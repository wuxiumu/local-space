# 迭代记录 — 剪映 Web 里的 Seedance 2.5：按秒写分镜，AI 视频像正经制片流程

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json title 41字过长，浏览器标签与搜索结果会被截断（证据：site.json "title": "剪映 Web 里的 Seedance 2.5：按秒写分镜，AI 视频像正经制片流程"）
2. layout.php 缺少 favicon、og:title、og:description、og:type、theme-color 等 meta 标签（证据：views/layout.php <head> 内仅有 charset、viewport、title、description、css）
3. layout.php 同步加载 site.js 阻塞首屏渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题41字超出浏览器标签与搜索展示安全长度，精简后保留 Seedance 2.5、分镜、制片流程三个核心词）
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
- `data/content.json`：takeaways 后新增 quotes 金句卡片（5 张，英文原句一字不差 + 中文翻译点评）；原文块后新增 media-guide 媒体导读与三个本站解读块（「按秒导演」意味着什么 / 厂商内容识别 / 什么人值得试）；source 前新增 checklist「今日清单」（5 条）
- 新增 720×405 深色剪辑台风格封面 `assets/img/cover.svg`（时间轴刻度 + 「按秒写分镜」+ 30s 标识），hero 挂 cover/cover_alt
- `site.json` version 0.2.0 → 0.3.0
### 为什么
- 原文是带推广属性的实测：金句区让读者一眼拿到核心论断，解读区补齐工作流视角与利益相关披露，清单把「读完」变成「今天能做」
### 下一步
- 有条件时按清单实测 30 秒生成与 Skill 复用，回填真实翻车点与限制；需要时把配图下载进包内替换 CDN 直链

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
