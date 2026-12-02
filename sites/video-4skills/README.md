# AI Agent + 4 Skill 日更视频工作流 — 原型站点包

解读 oil-oil @I_am_oil_oil 2026-12-02 的 X 长文《不用手动剪片，年更 300 多期：我用 AI Agent + 4 个 Skill 搭的视频工作流（完整图文版）》。
站点的骨架跟着原文走：选题闭环（oil-content-plan）→ 写稿（oil-video-script）→ 录剪（Oil Studio / oil-studio-skill）→ 封面分发（oil-cover / video-publisher），外加按需的 Oil Slide 与全部开源资源链接。

```
site.json           站点清单：导航锚点、来源声明
data/
├── content.json        全部文案（机制卡 / 实测数字 / 资源清单）
├── source.json         来源与数据快照（source 块读取）
└── raw/                抓取留档：tweet.json、article.md
views/home.php      Hero（chips 胶囊）+ 标准内容块顺序渲染
assets/css/theme.css 石油橙 + 石墨主题覆盖
api/                like / feedback（模板自带）
```

## 改内容
全部文案在 `data/content.json`；关键数字（186 / 42 / 41 分钟 / 99% / 25-36 字句长）来自原文，改动前对照 `data/raw/article.md`。
