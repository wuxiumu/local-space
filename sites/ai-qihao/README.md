# AI 起号 7 步路线 — 原型站点包

解读路飞 @0xluffy_eth 2026-12-01 的 X 长文《AI 时代起号全攻略：从 0 到第一批粉丝的 7 步路线【附 7 段提示词】》。
把一条推文长文做成可边看边抄作业的操作手册：平台红线、7 步（每步一段可复制提示词）、5 条禁区、4 平台 AI 声明入口。

```
site.json        站点清单：标题、导航锚点、数据源声明
data/
├── content.json      全部文案与 7 段提示词（改内容只动这里）
├── source.json       来源与数据快照（source 块读取）
└── raw/              抓取留档：tweet.json（fxtwitter 原始响应）、article.md（正文提取）
views/home.php   五段版式：Hero → 红线+分工 → 7 步路线 → 禁区+声明 → 尾部标准块
assets/          css/site.css（夜航蓝 + 朱砂红主题）、js/site.js（复制提示词 / 清单 / 点赞留言 / 高亮）
api/             like.php / feedback.php（模板自带）
```

## 改内容
文案都在 `data/content.json`：`steps[]` 每步的 `why` / `prompt` / `note`；`redlines.items[]`；`disclose.rows[]`。
提示词按原文逐字录入（镜像接口压平了换行，分段为按原文语义还原），改动时保持与 `data/raw/article.md` 可对照。

## 改样式
`assets/css/site.css` 顶部 `:root`：`--navy` 是夜航底、`--accent` 朱砂红、`--amber` 罗盘蓝；迭代记录页复用这些变量。

## 记录优化
每次改动在 `CHANGES.md` 顶部追加一条，并同步 `site.json` 的 `version` / `updated`；站内入口 `/p/ai-qihao/changelog`。
