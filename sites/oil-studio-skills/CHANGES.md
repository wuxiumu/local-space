
## v0.3.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 的 title 与 desc 写死「3 个」且过长，内容增长后会失真且被截断（证据：site.json "title": "Oil Studio + 3 个 GitHub Skill：自动化视频工作流实操手册" / "desc": "...三个 MIT 开源 Skill..."（139字，结尾无标点））
2. layout.php 缺少 og:title、og:description、og:type、favicon 与 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 charset/viewport/title/description/stylesheet）
3. site.js 同步加载阻塞首屏渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题 42 字含硬编码「3 个」会随内容增长失真，原描述 139 字远超建议上限且缺结尾标点）
- site.json：按审计问题修补
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用
## v0.3.0 · 2026-12-02 · 深化：references 级操作细节
### 改了什么
- 新增 data/guide-06-package.md：内容包 JSON 模板、平台字段上限口径、封面平台映射、config.mjs onboard 与 check-package 排查命令
- 新增 data/guide-07-cover-agent.md：oil-cover 零 key 自主模式 9 步 SOP（含 --composite-base 本地合成命令）
- 新增「铁律」cards 块 id=iron-rules：交叉核对四个仓库 SKILL/references 里写死的硬约束（生图纪律、授权语义、三道门禁、可逆纪律）
### 为什么
- README 只给能力面，references/ 才是照着做不踩坑的细节；用户要求越详细越好
### 下一步
- 本机实测链路后补「亲测记录」；oil-oil 若开源 oil-content-plan 再更新选题章节
## v0.2.0 · 2026-12-02 · 首版内容：四仓库深读 + 实操手册
### 改了什么
- data/raw/ 落档 fxtwitter 通道的 tweet.json / article.md；data/source.json 记录来源与快照
- content.json 换成真实内容：机制拆解、四资源盘点、五段实操指南（4 组可复制命令集 data/guide-0*.md）、边界/风险/数据可信度、7 项今日清单、逐字留档原推正文
- 补 views/blocks/code.php（复用自 muse-video-guide）与 site.css 的 .codebox/.hero-chips、site.js 的复制代码块；home.php 支持 chips 与 subtitle 内联，media-guide 归入解读层
- 新增 assets/img/cover.svg 图解封面（720×405，五段流水线 + 星数快照）
### 为什么
- 原推是推荐位短文，干货在 4 个仓库里；按用户要求做越详细越好的深度解读与实际操作步骤
### 下一步
- 实测跑通 video-publisher 后可加「亲测记录」块；oil-media-skills 的 auto-publish 收录后更新流水线章节
# 迭代记录 — Oil Studio + 3 个 GitHub Skill：自动化视频工作流实操手册

## v0.1.0 · 2026-12-02 · 初始化脚手架
### 改了什么
- 由 `bash scripts/new_site.sh` 从 `sites/_template/` 复制生成
### 为什么
- 新建一个原型站，用来验证一个想法
### 下一步
- 把 data/content.json 的占位文案换成真实内容
