# 迭代记录 — 闲鱼卖 Skill 的本质是信息差、认知差、执行差——大众 skill 利不到五毛

## v0.4.1 · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. site.json title 长达41字，浏览器标签与搜索结果会被截断（证据：site.json "title": "闲鱼卖 Skill 的本质是信息差、认知差、执行差——大众 skill 利不到五毛"）
2. layout.php 缺少 favicon、og:title、og:description、og:type、theme-color 等 meta 标签（证据：views/layout.php <head> 内仅有 charset、viewport、title、description、stylesheet）
3. site.js 同步加载阻塞页面渲染（证据：views/layout.php <script src="<?= proto_url($site, 'assets/js/site.js') ?>"></script>）

### 改了什么
- site.json 文案：title/desc 更新（原标题41字过长会被截断且含内部术语感；原desc含'因冷'疑为笔误但保持原意仅微调标点）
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
- `data/content.json`：takeaways 后新增 `quotes` 金句卡片区（6 张，quote 均一字不差摘自原文）；原文块后、source 前新增 `media-guide`（原推配图导读）与三个本站解读块 `insight-model` / `insight-verify` / `insight-compliance`，及 `checklist` 今日清单（7 条，只取合规可执行动作）
- `assets/img/cover.svg`：新增 720x405 深色封面——prompt→提示词工程→GPTs/agents→skill→数字员工五代阶梯 +「踩在换挡的那一脚」；hero 增加 cover / cover_alt
- `site.json`：version 0.2.0 → 0.3.0
### 为什么
- 让读者不翻完全文也能拿到核心句；对「五次迭代」框架给出价值与局限（对照本站 khazix / eternityspring 两帖的开源互惠路径）、区分可验证判断与私域话术、把原文灰色表述整理成风险提示而非操作指南，延续 license_note 的「作者自述、勿作行动依据」口径
### 下一步
- 若原图 CDN 恢复可达，把 media-guide 的直链换成站内 gallery 块；视反馈决定是否补「五代替换线」时间轴图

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
