# 迭代记录 — AI 情报站 · 20 站合集

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. layout.php 缺少 Open Graph 标签、favicon 与 theme-color，社交分享无卡片且浏览器请求 /favicon.ico 404（证据：views/layout.php <head> 内仅有 charset/viewport/title/description/stylesheet，无 og: 或 link[rel=icon]）
2. site.js 同步加载阻塞首屏渲染（证据：views/layout.php 底部 <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）
3. data/content.json 引用的 hero.cover 路径不存在于站内资源目录（证据：data/content.json "cover": "img/hub-cover.svg"，但 collect.php 兜底逻辑与站点结构表明图片应位于 assets/img/ 下，该相对路径无法被 proto_res 正确解析为 assets/img/hub-cover.svg）

### 改了什么
- site.json 文案：title/desc 更新（原 desc 含「全部」绝对化表述且偏长，精简后更准确反映自动收录机制）
- views/layout.php：按审计问题修补
- views/layout.php：按审计问题修补
- data/content.json：按审计问题修补

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

## v0.4.0 · 2026-12-02 · 标题数字改实时统计
### 改了什么
- 抽出 views/collect.php 公共采集器；home.php 用 {N} 占位在渲染时替换为实时收录数；site.json / content.json / 封面 SVG 去掉写死的「20 站」
### 为什么
- 合集会随新 X 站自动增长，固定数字的表述会失真
### 下一步
- 可选：把 {N} 机制回填到模板，供未来其它导航站复用

## v0.3.0 · 2026-12-02 · 改为自动收录（live 合集）
### 改了什么
- views/blocks/sitesgrid.php 支持 live 模式：扫描 proto_site_list()，凡 source.url 在 x.com/twitter.com 的站点自动入列，按 hero.kicker 自报分类分组，未知进「更多 X 站」
- data/content.json 七个静态 grid 块替换为单个 live 块；样式补充分组标题
### 为什么
- 新内容持续进来时不想每次手改本页——约定「站点自我介绍」四件套：site.json（title/desc）+ data/source.json（url/author/kind）+ hero（kicker 分类/cover 封面）
### 下一步
- 若要固定分类外的新分组名，把 $known 增补一行即可；也可考虑给 site.json 加 hub.category 显式声明

## v0.2.0 · 2026-12-02 · 合集内容上线（20 站 × 7 分类）
### 改了什么
- data/content.json 按七分类生成 sitesgrid 卡片；views/blocks/sitesgrid.php 自定义块 + 样式；封面取自各站 cover.svg；site.json 定稿标题简介
### 为什么
- 主站首页列表按字母排序、新旧混排，找齐 20 站费劲——需要一个同风格的导航合集
### 下一步
- 每新增一站，把 id 加进对应分类即可；考虑自动从 api/proto.php 拉取

## v0.1.0 · 2026-12-02 · 初始化脚手架
### 改了什么
- 由 `bash scripts/new_site.sh` 从 `sites/_template/` 复制生成
### 为什么
- 新建一个原型站，用来验证一个想法
### 下一步
- 把 data/content.json 的占位文案换成真实内容

### 回滚修正
- 回滚：hero.cover 路径补丁系审计误报（proto_res 对「img/…」自动拼 assets/，原引用本就有效），已恢复 img/hub-cover.svg
