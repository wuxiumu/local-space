# 外星人科普带货 · 8 步实操 — 原型站点包

解读老杨 @yhslgg 2026-12-02 的 X 长文《外星人科普视频带货实操教程：一个外星人陪你唠科普，唠着唠着把牙膏卖了》。
把「神话研究所」式的外星人对话科普带货做成可照做的作业手册：养号 → 豆包三步出稿（文案 / 脚本 / 提示词）→ LibTV 角色与声音绑定 → 剪映拼片 → 发布，全程附价格账与坑位汇总。

```
site.json           站点清单：导航锚点、来源声明
data/
├── content.json        全部文案（8 步详解 / 成本 / 八坑 / 清单）
├── source.json         来源与数据快照（source 块读取）
└── raw/                抓取留档：tweet.json、article.md
views/home.php      Hero（chips 胶囊）+ 标准内容块顺序渲染
assets/css/theme.css 深空绿 + 星紫主题覆盖
api/                like / feedback（模板自带）
```

## 改内容
步骤文案在 `data/content.json` 的对应块里（`step0`-`step8`、`cost`、`pitfalls`、`todo`）。
注意边界：原文的五段脚本指令 / 六段提示词指令 / 风格前缀全文在配图中，本站未收录也未杜撰；新增内容时对照 `data/raw/article.md`。
