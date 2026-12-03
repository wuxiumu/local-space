# 迭代记录 — AI 时代生存笔记：如何在未来十年保持竞争力

## v0.2.4 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. layout.php 缺少 og:title、og:description、og:type、favicon 与 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 title 与 description meta，无 link[rel=icon] 及任何 Open Graph 标签）
2. site.js 同步加载阻塞首屏渲染（证据：views/layout.php 倒数第3行 <script src="<?= proto_url($site, 'assets/js/site.js') ?><?= $v ?>"></script>）
3. CHANGES.md 最新记录 v0.2.2 与 site.json version 0.2.3 不一致（证据：审计信号指出 CHANGES.md 最新为 v0.2.2，而 site.json "version": "0.2.3"）

### 改了什么
- site.json 文案：title/desc 更新（原 desc 无误但需用于 og:description，保持原样即可；此处不改动 site.json 的 status 字段）
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.2.2 · 2026-12-02 · 自动生成信息图封面
### 改了什么
- 新增 assets/img/infographic.svg（分类 + 标题 + 核心要点 + 平台数据快照），回填 hero.cover
### 为什么
- 合集导航与信息流需要每站有图文封面；X 图片 CDN 不可达，用站内信息图替代
- 修正：favicon 引用改为 proto_url+assets/img 实际文件（原补丁路径 404）

### 下一步
- 需要更精致的视觉时可人工重绘本图

## v0.2.1 · 2026-12-02 · 根治图示卡类名冲突与样式缓存
### 改了什么
- 图示卡根节点类改为 `figv-<变体>`：修复 `fig-path / fig-trio / fig-stack / fig-rows / fig-quote / fig-bullets` 根节点与内部元素同名导致样式套两遍的问题（图 6B 整卡塌成 1/5 宽的元凶）
- layout 的 css / js 链接追加 `?v=<版本号>`，绕过框架静态资源 1 小时缓存，发版即穿透
### 为什么
- v0.2.0 的路径网格修复在实测截图里反而把卡片压成了竖排乱条，排查发现是类名冲突而非网格本身
### 下一步
- 同一次改样式时同步升版本号，让 ?v= 缓存键跟着走；考虑在导出包 README 里提醒同样的缓存问题

## v0.2.0 · 2026-12-02 · 版式修复 + 可复用提示词上线
### 改了什么
- 图 6B 升级路径改固定 5 列网格，箭头落在列间距正中，不再出现孤卡掉行、箭头悬在卡外
- 图 7A 利基公式改「因子组 + = 结果组」两段结构，「=」不再单独悬在行尾，配色 pill 收紧到一行
- split / trio / stack 这类「卡片浮在页面上」的图注去掉多余包裹留白，图注与卡片收紧
- 原图缩略图统一 560px 高等宽裁切（点击仍可看完整大图），两页不再参差错落
- 新增「可复用提示词」区块（data/prompt.md + blocks/prompt.php + api/prompt）：把任意长文排成这种两页杂志信息图的完整提示词，【】分段、一键复制、接口不通时页面兜底拼接；导航加「提示词」
### 为什么
- 用户反馈样式有乱处：窄栏下 flex 换行导致路径卡与公式错乱，属版式硬伤；提示词是这类解读站真正可带走的产出
### 下一步
- 提示词区块补一个「只复制某一小节」的按钮；移动端（≤560）再截屏复查一次路径竖排效果

## v0.1.0 · 2026-12-02 · 两页信息图转成在线杂志版
### 改了什么
- 由目录内的两张原图起步，搭好站点包：`site.json` / `data/content.json` / `views/` / `assets/`，原件快照移入 `data/raw/`，展示副本入 `data/media/`
- 逐条转写两页信息图：七章（总起 / 变局 / 分界 / 出路 / 对照 / 涨粉 / 变现）正文 + 全部「图 x」卡片（12 种呈现变体）+ 两条收束金句 + 页脚免责
- `views/blocks/figure.php` 新增图示卡片段：quote / statement / tags / rows / timeline / split / numbered / path / market / trio / stack / bullets
- 米色纸面 + 衬线编辑部风主题：双栏章节（正文 | 图示）、金句分隔线、原图放大、点赞留言（api/like、api/feedback）、来源声明自定义块
### 为什么
- 内容本身是排好的杂志页，用网页重排后能逐章浏览、锚点直达，比看长截图可用；数字与判断保留「作者说法」标注，忠实转写不补事实
### 下一步
- 移动端把 split / timeline 的密度再收一收；考虑给每章加「一句话摘要」方便速读
- 有真实读者反馈后，决定要不要把「三件套 / 九种欲望」做成可勾选的自测清单
