# parent-meeting-ppt · 家长会 PPT 案例拆解站

原型站包（`/p/parent-meeting-ppt/`）。内容结构化转写自 X 长文：裴同学 @LucasPei181034《一份 9 块 9 的家长会 PPT 卖了 3 万份！变现80W！》（2026-12-01 发布）。

- `data/content.json` — 全部文案与块顺序（cards / richtext / steps / timeline / gallery / prompt / callout / checklist / source / feedback）
- `data/source.json` — 原文与作者信息；`data/raw/tweet.json` — 抓取到的原始响应
- `data/prompt.md` — 两段 AI 提示词，首页可一键复制（`api/prompt`）
- `data/media/` — 原文 24 张配图 + 封面（版权归原作者，仅内网学习存档）
- `views/blocks/timeline.php` — 本包新增的校历时间线块
- `assets/css/site.css` — 「水彩教室」主题：浅纸底、深蓝标题、橙色圆点序号
