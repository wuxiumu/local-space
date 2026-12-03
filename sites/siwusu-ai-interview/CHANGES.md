# 迭代记录 — 每晚 9 点，AI 来采访我：把脑子里的经验逼成笔记的闭环

## v0.1.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json title 29字偏长，浏览器标签与搜索结果会被截断（证据：site.json "title": "每晚 9 点，AI 来采访我：把脑子里的经验逼成笔记的闭环"）
2. layout.php 缺少 favicon、og:title、og:description、og:type、theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <meta name="description"...> 之后直接是 <link rel="stylesheet"）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原 desc 119字超出建议上限，且包含「本站含」等内部视角措辞，精简至110字内并改为面向读者的客观描述）
- site.json：按审计问题修补
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.1.0 · 2026-12-02 · 建站：原推留档 + 深度解读五件套
### 改了什么
- `scripts/fetch_link.sh` 标准通道（fxtwitter）抓取 @siwusuAI 原推，留档 `data/raw/tweet.json` / `article.md`；`data/source.json` 记录作者、时间、数据快照与授权说明
- `data/content.json`：要点卡、4 条逐字金句、原推全文（逐字留档层）、原推媒体导览（3 张配图仅回链，不臆测图内内容）、4 个解读块（机制四层拆解 / 适用边界与数据打通问题 / 数据与立场可信度 / 本站推演的升级路径）、7 条今日清单、来源与反馈块
- 手绘 `assets/img/cover.svg` 图解卡：素材层 → 触发层 → 表达层 → 沉淀层 四步闭环
- hero.kicker 定为「提示词与Agent工作流」，进 ai-intel-hub 合集对应分组
### 为什么
- 原推收藏（324）超过点赞（296），是典型的「存下来照做」型工作流干货，值得按转载+解读标准留档
- 原文极短且含未验证自述（一周七八篇笔记）与未展开环节（Grokbot 如何访问 Flomo/小红书），解读层需把机制、边界与数据可信度分开标注
- 修正：favicon 引用改为 proto_url+assets/img 实际文件（原补丁路径 404）

### 下一步
- 若原推配图日后本地可达，补真实截图说明进媒体导览
- 视反馈把「追问角度清单」扩成可复制的提示词块（走 api/prompt）
