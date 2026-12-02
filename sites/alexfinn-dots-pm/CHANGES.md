# 迭代记录 — 别把 ChatGPT Dots 当助理，把它当「项目经理」

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json 标题 29 字偏长，浏览器标签与搜索结果会被截断（证据：site.json title: "别把 ChatGPT Dots 当助理，把它当「项目经理」"）
2. layout.php 缺少 favicon、og:title、og:description、og:type、theme-color，且 site.js 同步加载阻塞渲染（证据：views/layout.php <head> 内无上述标签；<script src="..."></script> 无 defer）
3. data/content.json 中 takeaways 卡片描述里的 GitHub 路径缺 https:// 协议头，属无效站内资源引用（证据：data/content.json cards[3].desc: "...开源：github.com/finna/project-manager-skill。"）

### 改了什么
- site.json 文案：title/desc 更新（原标题 29 字超出建议上限，搜索与标签页会截断；精简后保留核心对比关系）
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

## v0.3.1 · 2026-12-02 · 金句复核：逐字对齐原文
### 改了什么
- 复检发现金句区个别引文存在跨行拼接/引号样式改动，已替换为与 data/raw/article.md 逐字一致的原文行
### 为什么
- 金句必须一字不差；允许的仅是「保留原标点、压平换行」的展示性处理
### 下一步
- 跨段引用拆成多张卡，不做句子拼接

## v0.3.0 · 2026-12-02 · 内容升级：金句 / 多维解读 / 今日清单
### 改了什么
- takeaways 后新增 quotes 金句块（5 张：英文原句 + 中文短标 + 翻译点评）
- 原文后、source 前新增 3 个 origin=interpret 解读块：「harness > 模型」观点拆解（对照 khazix 中台思路）、PM 心智机制 steps（定目标线程→逐步验收→写回 Space→多项目并行）、适用边界与风险
- source 前新增今日清单 checklist（5 条可执行动作）；新增 assets/img/cover.svg（720x405 深色中枢-线程拓扑封面）并挂到 hero
### 为什么
- 原推只有「结论 + 做法」，缺理解路径：金句区降低抓取成本，解读区讲清论点边界、机制细节与成本风险，清单把方法转成当天能做的动作
### 下一步
- 观察 checklist 勾选与停留数据；Dots 功能改版后及时校准「适用边界」一节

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
