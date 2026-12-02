# 黄小鱼的 X 帖文档案（sites/huangxiaoyu0825）

@huangxiaoyu0825（黄小鱼｜生财有术）X 公开帖文的本地归档浏览站。
**数据来自 https://x.com/huangxiaoyu0825**，页面只读展示，会随同步批次持续更新。

## 访问

- 本机：http://127.0.0.1/p/huangxiaoyu0825/
- 局域网：http://&lt;Mac 内网 IP&gt;/p/huangxiaoyu0825/
- 详情页：`/p/huangxiaoyu0825/post?id=<帖文 id>`（带 `&poster=1` 直接弹出分享海报）
- 同步说明页：`/p/huangxiaoyu0825/sync`（数据来源、文件布局、再同步步骤）
- 数据监控页：`/p/huangxiaoyu0825/monitor`（是否落后 / 同步批次自检，每 30 秒轮询 `api/status`；外部监控也可直接轮询该接口）

## 目录

```
sites/huangxiaoyu0825/
├── site.json            站点清单
├── lib.php              数据读取与格式化辅助（无路由）
├── index.md / profile.md / posts/*.md   抓取时的 Markdown 原始档（人工核对用）
├── data/
│   ├── posts.jsonl      ★ 页面唯一数据源：每行一条帖文 JSON
│   ├── sync-state.json  同步游标、条数、类型分布、评论覆盖率
│   ├── profile.json     账号资料（展示用）
│   └── media -> ../media  图片经 /media/<file> 路由访问
├── media/               头像、封面、配图、视频预览图（79 个文件）
├── views/               layout / home（帖文流）/ post（详情）/ sync（说明）
├── assets/              site.css（模板冷色主题 + 本页专属样式）、site.js（筛选/搜索/分页）
└── CHANGES.md           迭代记录
```

## 更新数据（同步流程）

> 长文（article）帖的插图位置：页面按正文中「仅含空白的行」占位还原（占位数 = 图片数，或多 1 张视为题图）。
> 若后续同步能保留原文 blocks 结构（文本块与图片块的先后），位置即为精确还原，无需推断。

1. 拉增量：`from:huangxiaoyu0825`，`since_id=<sync-state.newest_post_id>`，recency 排序，`max_results<=25`。
2. 新帖按现有字段结构追加进 `data/posts.jsonl`；同步更新 `data/sync-state.json`
   （`synced_at` / `collected_count` / `newest_post_id` / `newest_created_at` / `types` / `collected_ids_newest_first`）。
3. 新图存入 `media/`，帖内 `local_file` 写 `media/<文件名>` 即可，页面无需改代码。
4. 按 AI.md 规则在 `CHANGES.md` 顶部记一笔并同步 `site.json` 的 `version` / `updated`。

## 注意

- 评论文本目前只覆盖了互动最高帖的部分，其余帖仅有 `reply_count`（详情页会说明），后续批次补全。
- 视频未下载文件，仅存预览图 + 跳转链接。
- 公开指标（粉丝数等）是抓取时点快照，实时数据以 X 主页为准。
