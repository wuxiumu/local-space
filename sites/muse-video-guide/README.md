# muse-video-guide — 一张对标图 + 一段广告词，让 Muse 直接出带货视频

X 长文实测拆解原型站：AI 猫主播 30 秒竖版带货视频的两条制作路线（多 AI 调度 vs Muse 单干）、10 个坑与全套可复制提示词。

- 访问：`http://127.0.0.1/p/muse-video-guide/`（局域网同端口同路径）
- 来源：`https://x.com/Kainative/status/2127584703163056352`（大宇 @Kainative，2026-12-01 发布）
- 抓取：`bash scripts/fetch_link.sh <链接> sites/muse-video-guide/data/raw`（统一标准，见根目录 AI.md 第 13–15 条）
  - `data/raw/tweet.json` 原始响应留档（fxtwitter），`data/raw/article.md` 提取稿
  - `data/source.json` 来源快照，页脚「来源」区块自动渲染

## 数据与视图分工

- `data/content.json` — 全部页面内容（55 个块，顺序即页面顺序）
- `data/*.md` — 15 份提示词 / 命令原文（`code` 块按 `file` 引用，单层文件名）
- `assets/img/` — 封面、对标图、三幕取帧、作者头像（pbs.twimg.com 经代理下载，本地化）
- `views/blocks/` — 在模板自带块之外新增三种：
  - `code.php` 代码/提示词块（字数统计 + 一键复制，复制走 DOM，不依赖接口）
  - `table.php` 表格块（分工 / 成片规格 / 路线对比）
  - `pits.php` 踩坑清单（编号 + 状态标签「已解决 / 接受现状 / 解决办法 / 部分验证」+ 现象/原因/解决三行）
- `assets/css/site.css` — 「剪辑棚」暗色主题（皇冠金强调色），改 `:root` 变量即可换肤
- `assets/js/site.js` — 在模板交互之上增加 `[data-copy-code]` 代码块复制

## 接口

`api/ping`、`api/changes`（框架自带）、`api/like`、`api/feedback`（页面留言区）。

改动请记 `CHANGES.md` / 站内 `/changelog`，并同步 `site.json` 的 version 与 updated。
