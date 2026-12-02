# 原型站点包（脚手架）

一个目录 = 一个站点。新建：`bash scripts/new_site.sh <id> "标题"`，会把本目录复制成 `sites/<id>/` 并替换 `oil-studio-skills` / `Oil Studio + 3 个 GitHub Skill：自动化视频工作流实操手册` / `2026-12-02`。

```
site.json        站点清单：标题、类型、版本、导航、数据源声明（唯一必需文件）
data/            数据源：content.json（页面内容）、其它 JSON / 文本 / media 图片
views/           PHP 模板：layout.php 外框、home.php 首页、blocks/ 内容块片段
api/             可选接口：一个文件 = 一个接口，return 数组即可
assets/          css/site.css、js/site.js
state/           接口运行时可写的数据（like.json / feedback.json），git 忽略
CHANGES.md       迭代记录：每次优化追加一条（也可在站内 /p/<id>/changelog 页填写）
```

## 改内容
编辑 `data/content.json`：`hero` 是头图区，`blocks[]` 按顺序渲染，每个块的 `type` 对应 `views/blocks/<type>.php`。

已带的块：`richtext` 段落 / `callout` 要点 + 流程 / `steps` 步骤 / `cards` 卡片 / `gallery` 图片网格 / `compare` 对比滑块 / `prompt` 文本卡片（读 `data/prompt.md`）/ `checklist` 可勾选清单 / `feedback` 点赞留言 / `source` 来源声明（读 `data/source.json`）。

块上可加 `origin: "original"`（原文）或 `"interpret"`（本站解读），会显示对应的标签。

## 改样式
`assets/css/site.css` 顶部的 `:root` 变量：`--bg` `--paper` `--ink` `--muted` `--line` `--accent` `--amber`。迭代记录页也会用这些变量。

## 加接口
在 `api/` 里新建文件，例如 `api/hello.php`：

```php
<?php
// 框架已注入 $site、$input；return 数组 → {ok:true, ...}
return ['msg' => 'hello ' . $site['id'], 'count' => proto_state($site, 'hello.json', ['count' => 0])['count']];
```

访问 `/p/<id>/api/hello` 即得 JSON；POST 时用 `proto_state_update()` 原子改状态。已带 `api/like.php`、`api/feedback.php`，框架另提供 `api/ping`、`api/changes`。

## 记录优化
每次改动后，在站内 `/p/<id>/changelog` 底部填一条（标题 / 改了什么 / 为什么 / 下一步），或直接编辑 `CHANGES.md`，同时更新 `site.json` 的 `version` 与 `updated`。
