# 迭代记录 — AI Agent + 4 Skill 日更视频工作流

## v0.1.2 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 desc 结尾缺少句号，作为搜索摘要展示不完整（证据：site.json "desc" 字段末尾："附全部开源资源"）
2. layout.php 缺少 og:title、og:description、favicon 和 theme-color，导致社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 中仅有 title 和 description meta，无 link[rel=icon] 及任何 og: 标签）
3. site.js 同步加载阻塞首屏渲染，且注释残留其他站点名称（证据：views/layout.php 底部 <script src="..."></script>；assets/js/site.js 首行注释 "穿搭衣影解读站交互"）

### 改了什么
- site.json 文案：title/desc 更新（原 desc 结尾缺句号，搜索引擎截取摘要时观感不佳）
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
- 修正：favicon 引用改为 proto_url+assets/img 实际文件（原补丁路径 404）

### 下一步
- 需要更精致的视觉时可人工重绘本图

## v0.1.0 · 2026-12-02 · 首个版本：X 长文 → 工作流拆解站
### 改了什么
- 由 `bash scripts/new_site.sh` 脚手架生成，`bash scripts/fetch_link.sh` 抓取 oil-oil @I_am_oil_oil 2026-12-02 的 X 长文（fxtwitter 通道，快照留存 `data/raw/`）
- `data/content.json` 按原文五段重排：前提 → 4 Skill 流水线总览 → 选题闭环（机制三卡 + 三条心得）→ 写稿 → 录剪六卡 → 封面分发 → Oil Slide → 结论 → 开源资源 → 抄作业清单
- `views/home.php` 支持 hero chips；`assets/css/theme.css` 石油橙 + 石墨主题（网格底 Hero、等宽胶囊、终端味 kicker）
- 资源清单卡内挂原文链接（oil book / studio / 三个 GitHub 仓库）
### 为什么
- 原文最有价值的是「拍前打分 + 拍后 7 天数据 + 10 期一校准」这个可复制闭环，单独拆成三张机制卡；数字（186 处停顿 / 41 分钟后台）都保留原口径
### 下一步
- 原文配图（工作流图、界面图）因 X CDN 不可达未镜像，可后续补 gallery
- 可加一页「最小可行版」：只用 video-editor + oil-subtitle 两个开源 Skill 的低成本起步路径
