# 迭代记录 — AI 哄睡视频 · 四步复刻流程

## v0.1.2 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 desc 结尾无标点，作为搜索摘要观感不完整（证据：site.json "desc" 字段末尾："……配图合成"（无句号））
2. layout.php 缺少 og:title、og:description、theme-color 及 favicon，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 中仅有 title 和 description meta，无任何 Open Graph 或 theme-color 标签）
3. site.js 同步加载阻塞渲染，且首行注释误写为「穿搭衣影解读站」与本站内容不符（证据：views/layout.php 底部 <script src="..."></script> 无 defer；assets/js/site.js 第2行注释 "// 穿搭衣影解读站交互……"）

### 改了什么
- site.json 文案：title/desc 更新（原 desc 结尾缺句号，搜索摘要截断观感不佳；补全后更符合中文排版规范。）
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

## v0.1.0 · 2026-12-02 · 首个版本：X 长文 → 四步复刻解读站
### 改了什么
- 由 `bash scripts/new_site.sh` 脚手架生成，`bash scripts/fetch_link.sh` 抓取木马人 @cnyzgkc 2026-12-02 的 X 长文（fxtwitter 通道，快照留存 `data/raw/`）
- `data/content.json` 按原文重排为：案例三卡 → 核心公式 → 四步流水线 → 每步详解 → 六要素提示词 → 三种可迁移写法 → 延伸玩法 → 工具栈 → 复刻清单
- `data/prompt-audio.md` 把原文的声音提示词六项要求整理成可复制模板，`api/prompt.php` 供「复制全文」
- `views/home.php` 支持 hero chips（收益 / 涨粉数字胶囊）；`assets/css/theme.css` 夜潮蓝 + 月金主题（夜色渐层 Hero + 金色胶囊）
### 为什么
- 把一条读一遍就滑走的推文长文，变成能边看边抄作业的流水线手册；声音提示词是全文最值钱的部分，单独成块一键复制
### 下一步
- X 图片 CDN 本机不可达，原文截图未镜像；如网络可达可补 gallery 块
- 视读者反馈补「国内平台合规注意」一节（各平台 AI 声明要求）
