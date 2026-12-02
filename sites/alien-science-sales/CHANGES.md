# 迭代记录 — 外星人科普带货 · 8 步实操

## v0.1.3 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json desc 结尾缺少句号，作为搜索摘要展示不完整（证据：site.json "desc" 字段末尾："…成本账与八个坑"（无标点））
2. layout.php 缺少 og:title、og:description、og:type、favicon 和 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 charset、viewport、title、description 和两个 CSS link）
3. site.js 同步加载阻塞首屏渲染，且文件首行注释误写为「穿搭衣影解读站」与本站无关（证据：views/layout.php 底部 <script src="..."></script>；assets/js/site.js 第1行 // 穿搭衣影解读站交互）

### 改了什么
- site.json 文案：title/desc 更新（原 desc 结尾无标点，搜索摘要观感差，补上句号。）
- site.json：按审计问题修补
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补
- assets/js/site.js：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.1.1 · 2026-12-02 · 自动生成信息图封面
### 改了什么
- 新增 assets/img/infographic.svg（分类 + 标题 + 核心要点 + 平台数据快照），回填 hero.cover
### 为什么
- 合集导航与信息流需要每站有图文封面；X 图片 CDN 不可达，用站内信息图替代
### 下一步
- 需要更精致的视觉时可人工重绘本图

## v0.1.0 · 2026-12-02 · 首个版本：X 长文 → 8 步实操手册
### 改了什么
- 由 `bash scripts/new_site.sh` 脚手架生成，`bash scripts/fetch_link.sh` 抓取老杨 @yhslgg 2026-12-02 的 X 长文（fxtwitter 通道，快照留存 `data/raw/`）
- `data/content.json` 按原文重排：对标卡 → 五样准备 → 8 步总览 steps → 第 0-8 步逐段详解（每段的「坑」就近留在对应块）→ 成本四卡 → 八坑汇总 → 复述结论 → 今晚动手清单
- `assets/css/theme.css` 深空绿 + 星紫主题（夜空星点 Hero、UFO kicker、霓虹绿胶囊）
### 为什么
- 原文是「有手照着做就行」的教程，站点就做成了可勾选的作业手册；原文提示词全文在配图里（X CDN 不可达未镜像），已在 source.json 的 license_note 说明边界，只整理文字可见部分，不虚构指令原文
### 下一步
- 若图片可达，把五段脚本指令 / 六段提示词指令 / 风格前缀截图 OCR 后补成 prompt 块
- 可加「品类选题倒推表」：牙膏 / 益生菌 / 养生 / 母婴对应科普钩子速查
