# 任务与灵感收集箱插件 (`task-inbox`)

- **插件目录**：`plugins/task-inbox/`
- **默认插槽**：`dashboard`（权重 `15`，位于主机监控大屏下方、图文卡片流上方，可在 `/admin.html` 自由调整位置）
- **数据存储**：`data/task-inbox.json`（已加入 `.gitignore`，本地持久化）

## 核心功能（完整 CRUD）

1. **极速收集（Create）**：
   - 支持直接粘贴 **链接 + 文字描述**（例如 `https://x.com/majiabin/status/2128303482482692548 这条拆解很实用，后续做成专题站`），自动提取 URL 与来源平台（X / GitHub / 知乎 / B站 / YouTube / 网页），回车或点「加入收集箱」即刻保存。
   - 也支持打开完整弹窗填写链接、描述、标签、优先级与状态。
2. **列表浏览与检索（Read）**：
   - 支持按状态筛选（全部 / 待处理 / 进行中 / 已完成）和关键词搜索；
   - 每条记录显示 **创建时间**、来源徽章、可直达外链、文字描述、标签与优先级；
   - 支持展开/收起列表，保持首页整洁。
3. **在线修改与状态流转（Update）**：
   - 单击状态圆点/标签可快速在 `待处理 → 进行中 → 已完成` 间切换；
   - 点击「编辑」可在弹窗中修改全部字段。
4. **删除与 AI 协作（Delete & Export）**：
   - 支持单条删除；
   - 每条记录提供「复制给 AI」按钮（一键拼好链接 + 描述），顶部支持一键导出 Markdown 任务清单。

## 接口说明 (`/api/plugin.php?action=call&id=task-inbox&op=...`)

| `op` | 方法 | 说明 |
| --- | --- | --- |
| `list` | GET | 返回全部/筛选后的任务列表与状态计数 |
| `create` | POST (JSON) | 新增一条任务（支持 `raw` 一键智能解析或 `url` + `note`） |
| `update` | POST (JSON) | 按 `id` 修改字段（`url` / `note` / `tags` / `priority` / `status`） |
| `delete` | POST (JSON) | 按 `id` 删除一条任务 |
| `export_md` | GET | 返回 Markdown 格式清单文本 |

## 给 AI 的快速修改提示

> 例：「请修改 `plugins/task-inbox/`，给每条 X 链接增加一个“一键抓取成原型站”的快捷命令复制按钮。」
