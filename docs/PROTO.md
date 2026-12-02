# 原型站框架（`/p/`）

把想法快速变成可交互原型的那一层：**一个目录包 = 一个站点**，数据、模板、接口三分，每次优化都留痕。跑在现有 PHP 内置服务器上，不需要重启。

## 1. 新建站点

```bash
bash scripts/new_site.sh <id> "站点标题"
# → sites/<id>/ 已就绪，访问 http://<IP>/p/<id>/
```

`id` 只能是小写字母、数字、连字符。脚手架 `sites/_template/` 自带一套中性配色、常用内容块和点赞 / 留言接口。

## 2. 目录包

```
sites/<id>/
├── site.json        站点清单（唯一必需文件）
├── data/            ① 数据源：纯数据，无代码
│   ├── content.json      页面内容：hero + blocks[]
│   ├── source.json       来源信息（可选）
│   ├── prompt.md / *.txt 文本素材（可选）
│   ├── raw/              原始抓取快照（可选，留档用）
│   └── media/            图片，经 /p/<id>/media/<file> 访问
├── views/           ② PHP 模板，只负责渲染
│   ├── layout.php        外框：<head> / 导航 / 页脚，拿到 $content
│   ├── home.php          首页（入口视图）
│   ├── <view>.php        其它视图，如 about.php → /p/<id>/about
│   └── blocks/           内容块片段：<type>.php
├── api/             ③ 可选接口：一个文件 = 一个接口，return 数组即可
├── assets/          css / js / 字体，经 /p/<id>/assets/<path> 访问
├── state/           接口运行时可写的数据（*.json，git 忽略，没有对应路由）
└── CHANGES.md       ④ 迭代记录（git 跟踪）
```

改内容只动 `data/`，改样式只动 `views/` + `assets/`，要接口就在 `api/` 加文件。`views/changelog.php` 不用写：框架有默认的迭代记录页，站点放同名文件即可覆盖。

## 3. site.json

| 字段 | 说明 |
| --- | --- |
| `id` | 与目录名一致，`^[a-z0-9][a-z0-9-]*$`，以目录名为准 |
| `title` / `desc` | 站点名 / 一句话说明（首页列表和 `<title>` 用） |
| `type` | 数据结构类型，如 `explainer`（解读站）、`prompts`（提示词站）；只作标注 |
| `version` / `status` | 如 `0.1.0`；`draft` / `live` |
| `created` / `updated` | 日期；每次迭代更新 `updated` |
| `entry` | 入口视图名，默认 `home` |
| `nav[]` | `{label, to}`；`to` 是视图名（`changelog`）或 `#块id`（`#effect`） |
| `source` | 数据源声明：`kind` / `url` / `author` / `published` / `fetched` |

## 4. 内容与内容块

`data/content.json`：

```json
{
  "hero": { "kicker": "", "title": "", "subtitle": "", "cover": "media/cover.jpg",
            "actions": [{ "label": "看原文", "href": "https://…", "external": true }] },
  "blocks": [
    { "id": "what", "type": "richtext", "origin": "original", "title": "一、这是什么", "paragraphs": ["…"] },
    { "id": "how",  "type": "steps", "steps": [{ "title": "选照片", "desc": "…" }] }
  ]
}
```

- `blocks[]` 按顺序渲染，每个块先输出 `<section class="block block-<type>" id="<id>">` 和标题（`kicker` / `title` / `sub`），正文交给 `views/blocks/<type>.php`，片段里拿 `$block` 和 `$site`。
- `origin: "original"`（原文）/ `"interpret"`（本站解读）会显示对应标签。
- 资源引用写相对包的路径：`media/xxx.jpg` 走 media 路由，其它按 `assets/` 解析，用 `proto_res($site, $ref)` 输出。
- 新呈现方式 = 加一个块片段 + 在 content.json 里用它的 `type`；没实现的类型输出一行 HTML 注释，不会报错。

脚手架自带的块：

| type | 字段 | 效果 |
| --- | --- | --- |
| `richtext` | `paragraphs[]` `bullets[]` `quote` | 段落 / 列表，引用样式 |
| `callout` | `body` `flow[]{label,text}` | 要点 + 输入 → 做法 → 输出 |
| `steps` | `steps[]{title,desc}` `tip_label` `tip` | 编号步骤 + 提示 |
| `cards` | `cards[]{title,desc,quote,tags[]}` | 卡片网格，`quote` 是引用的原文 |
| `gallery` | `items[]{src,title,caption}` | 图片网格，点击放大 |
| `compare` | `items[]{label,before,after,caption}` | 左右拖动的对比滑块 |
| `prompt` | `file` | 文本卡片，按【】小节分块，一键复制（走 `api/prompt`） |
| `checklist` | `items[]` | 可勾选清单，进度存浏览器 localStorage |
| `feedback` | — | 点赞 + 留言（走 `api/like`、`api/feedback`） |
| `source` | — | 来源声明，读 `data/source.json` |

## 5. 路由

| 路径 | 行为 |
| --- | --- |
| `/p/<id>/` | 入口视图 |
| `/p/<id>/<view>` | 视图：站点包 `views/` 优先，其次框架默认视图（目前只有 `changelog`） |
| `/p/<id>/api/<name>` | 接口：站点包 `api/` 优先，其次框架默认接口（`ping`、`changes`）；统一 JSON |
| `/p/<id>/data/<name>.json` | 数据文件只读（只限 `data/` 顶层） |
| `/p/<id>/media/<file>` | `data/media/` 里的图片 |
| `/p/<id>/assets/<path>` | 包内 `assets/` 静态文件 |
| `/p/_static/<file>` | 框架自带静态文件（迭代记录页的 css / js） |

独立部署（见第 9 节）时 URL 少一层 `/p/<id>` 前缀，且有两种形态（站点包 site.json 的 `clean_urls` 开关）：**universal**（默认，零配置）视图是 `/changelog.php` 跳板、接口是 `/api.php?name=x`；**clean**（需服务器 rewrite 到 index.php）是 `/changelog`、`/api/x`。静态资源两种形态都指向导出时平铺的真实文件（`/assets/…`、`/media/…`、`/_static/…`）。所以模板和接口里的站内链接一律用 `proto_url()` / `proto_res()` 生成，不要手写任何 URL。

`site.json`、`views/`、`api/` 源码、`state/`、`data/raw/` 都没有路由，HTTP 拿不到。

## 6. 接口

`api/<name>.php` 里 `return` 一个数组，框架合并成 `{ok: true, ...}`；抛 `ProtoError` 得到 `{ok: false, msg}` + 对应状态码；文件里不要 `echo`（输出会被丢弃）。

```php
<?php
// api/like.php —— 运行时已注入 $site（清单）、$input（GET + JSON/表单 body 合并）
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $state = proto_state_update($site, 'like.json', fn($s) => ['count' => (int)($s['count'] ?? 0) + 1], ['count' => 0]);
} else {
    $state = proto_state($site, 'like.json', ['count' => 0]);
}
return ['count' => (int)($state['count'] ?? 0)];
```

状态存储只有三个函数：`proto_state()` 读、`proto_state_save()` 整体覆盖、`proto_state_update()` 加锁后读改写。文件都在 `state/` 下，git 忽略。

服务以 root 运行，所以框架写文件一律**原地覆盖**（属主不变）；新建的 `state/*.json` 会放开为 666，本机账号也能整理。

## 7. 迭代记录

`CHANGES.md`，新条目在最上面：

```markdown
## v0.2.0 · 2026-12-03 · 对比图改成拖动分割线
### 改了什么
- …
### 为什么
- …
### 下一步
- …
```

- 站内 `/p/<id>/changelog` 渲染成时间线，底部表单「记录一次优化」→ `POST /p/<id>/api/changes`（`title` 必填，`what` / `why` / `next` 每行一条，`version` 留空自动把末位 +1），写完同步 `site.json` 的 `version`、`updated`。
- 代码里直接调 `proto_changes_append($site, [...])` 效果相同。
- 规则：改了站点包就记一条（见 AI.md 第 11 条）。

## 8. 框架函数速查

| 函数 | 用途 |
| --- | --- |
| `proto_url($site, $path)` | 站内 URL，`/p/<id>/assets/css/site.css` |
| `proto_res($site, $ref)` | 数据里的资源引用 → URL |
| `proto_data($site, 'content')` | 读 `data/content.json`（请求内缓存，缺失 → 500 点名文件） |
| `proto_text($site, 'prompt.md')` | 读 data 文本文件 |
| `proto_block($site, $block)` | 渲染一个内容块 |
| `proto_state()` / `proto_state_save()` / `proto_state_update()` | 状态存储 |
| `proto_input()` | 合并后的请求参数 |
| `proto_changes($site)` / `proto_changes_append($site, $entry)` | 读 / 追加迭代记录 |
| `proto_title('标题')` | 视图里设置 `<title>` |
| `proto_inline($text)` | 轻量行内 Markdown（代码 / 加粗 / 链接），先转义 |
| `proto_resolve($base, $rel)` | 把相对路径安全解析到目录内 |
| `h($s)` | HTML 转义 |
| `proto_head_tags($view)` / `proto_foot_tags($view)` | 框架默认视图需要的 css / js 标签，layout 里输出 |

只用 PHP 核心扩展，没有额外依赖。

## 9. 独立部署：导出到你自己的服务器

站点包本身不带运行时，用一条命令把它和框架内核拼成一个自包含项目：

```bash
bash scripts/export_site.sh shadow-outfit-skill
# → dist/shadow-outfit-skill/ （git 忽略，可反复重新导出）
```

```
dist/<id>/
├── index.php                 独立入口
├── assets/ media/ _static/   公开静态资源平铺副本（真实文件，服务器直接服务，不经过 PHP）
├── <view>.php / api.php      视图与接口跳板（universal 链接形态，能执行 PHP 就能用）
├── proto/                    框架内核副本（Web 上应封禁）
├── sites/<id>/               站点包本体（Web 上应封禁）
├── .htaccess                 Apache：封禁 + 真实文件直出 + clean URL 兜底（nginx 不读它）
└── README.md                 部署说明（随包生成）
```

**两种链接形态**（站点包 site.json 的 `"clean_urls"` 开关，默认 universal）：

| | universal（默认，零配置） | clean（需 rewrite 到 index.php） |
| --- | --- | --- |
| 视图 | `/changelog.php` | `/changelog` |
| 接口 | `/api.php?name=like` | `/api/like` |
| 样式 / 图片 | `/assets/…`、`/media/…`（两种形态相同） | 同左 |

universal 模式对服务器唯一的要求是「能执行 PHP」：nginx / Apache / 宝塔的默认配置，传上去就能跑——样式和图片因为平铺成了真实文件，**不依赖任何 rewrite**，这正是修复「部署后没样式」的关键。

本机验证两种形态：

```bash
php -S 0.0.0.0:8080 -t dist/<id> dist/<id>/index.php   # 模拟 rewrite 全接管（Apache+htaccess / clean）
php -S 0.0.0.0:8080 -t dist/<id>                       # 模拟 nginx 静态直出（无 rewrite，universal）
```

部署要点：

- **上传别漏掉隐藏文件 `.htaccess`**（FTP / 面板文件管理要开「显示隐藏文件」）。
- nginx 不读 `.htaccess`。universal 下不配也能跑，但强烈建议加两行封禁，避免 `/sites/…`（数据源文件）和 `/proto/…`（框架源码）被直接访问：

```nginx
location ^~ /sites/ { deny all; }
location ^~ /proto/ { deny all; }
```

- 想要 clean URL：`site.json` 加 `"clean_urls": true` 重新导出，并让未知请求 rewrite 到 index.php——Apache 由包内 `.htaccess` 自动完成；nginx 在 server 块加 `try_files`（包内 README 有完整示例）。
- 让 PHP 运行用户可写 `sites/<id>/state/`、`sites/<id>/CHANGES.md`、`sites/<id>/site.json`（点赞留言、「记录一次优化」要写文件），例：`chown -R www-data:www-data sites/<id>`。
- 导出会把当时的 `state/`（点赞 / 留言）一并带上，不需要就清空对应 JSON，或导出前先清。
- 服务器上改内容：改 `sites/<id>/data/` 里的 JSON / Markdown 即改页面；图片因为平铺了副本，改完要重新导出上传。
- 本机开发照旧走 `/p/<id>/`，导出包是产物，两边互不影响。
