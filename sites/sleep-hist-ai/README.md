# AI 哄睡视频 · 四步复刻流程 — 原型站点包

解读木马人 @cnyzgkc 2026-12-02 的 X 长文《那套用AI做哄睡视频 年入70万美元的流程，被我用Seed Audio 1.5 完美复刻了！》。
把「年入 70 万美元的 AI 历史哄睡频道」拆成可照做的四步：选故事 → 写稿子 → 生成声音 → 配图合成，附六要素声音提示词模板（一键复制）与复刻清单。

```
site.json           站点清单：导航锚点、来源声明
data/
├── content.json        全部文案（案例 / 四步 / 玩法 / 清单）
├── source.json         来源与数据快照（source 块读取）
├── prompt-audio.md     声音提示词六要素模板（prompt 块 + api/prompt 读取）
└── raw/                抓取留档：tweet.json、article.md
views/home.php      Hero（chips 胶囊）+ 标准内容块顺序渲染
assets/css/theme.css 夜潮蓝 + 月金主题覆盖
api/                like / feedback / prompt
```

## 改内容
全部文案在 `data/content.json`；提示词改 `data/prompt-audio.md`（保持【】分节）。
原始依据对照 `data/raw/article.md`，数字与口径不要脱离原文。
