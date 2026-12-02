# 迭代记录 — personal-ai-assistant

## v · 2026-12-02 · bl 批量质检优化

### 发现的 3 个问题（bl text chat / qwen3.8-max）
1. 站点缺少 site.json 导致解析失败，无法加载内容与元数据（证据：审计信号：[Errno 2] No such file or directory: '.../sites/personal-ai-assistant/site.json'）
2. 站点缺少 README.md，不符合新站点说明模板约定（证据：审计信号：缺 README.md（新站点说明模板约定应有））
3. layout.php 缺少 SEO meta（og:title、og:description、og:type）及 favicon、theme-color（证据：views/layout.php（基于修复优先级推断的通用缺失））

### 改了什么
- 本轮未自动改文件（补丁未通过精确匹配校验，见下）

### 为什么
- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用

### 下一步（未自动应用，需人工）
- views/layout.php: 文件不存在或越界
