# nana 的 AI 自媒体复盘（站点包）

nana（@nanayaya093）X 长文《从0到4万粉，单月变现六位数，如何靠Codex剪辑逆袭AI自媒体赛道？》的结构化摘编站。
正文为要点摘编 + 短引用，配原文截图留档；来源、数据快照与版权声明见 `data/source.json` 与首页「来源与留档」块。

- 访问：`http://127.0.0.1/p/nana-codex-ai/`（迭代记录 `/p/nana-codex-ai/changelog`）
- 留档：`data/raw/tweet.json`（fxtwitter 原始响应）、`data/raw/article.md`（正文提取稿），由 `bash scripts/fetch_link.sh <链接> sites/nana-codex-ai/data/raw` 抓取
- 图片：`assets/img/`，共 25 张原文配图 + 作者头像。本机直连 `pbs.twimg.com` 不通，经 `images.weserv.nl` / `wsrv.nl` 镜像落盘（`?name=large` → maxw=1500, q=85）

## 结构速览（data/content.json）

| 锚点 | 内容 | 块型 |
| --- | --- | --- |
| #source | 来源与声明 | source |
| #result | 4 个月成绩单 + 数据现场 | cards + gallery |
| #s1 | 一、做对了什么：底子 / 红利 / 模式先行 | richtext + cards + callout + gallery |
| #s2 | 二、工业流水线：赛道地图 / 72h 雷达 / 成稿 / 复盘 | richtext + steps + checklist + gallery |
| #s3 | 三、Codex 剪辑：人机分工 / 三误区 / 四路线实测 / 蒸馏闭环 | callout + cards + steps + gallery |
| #s4 | 四、三个商业真相 + 整盘布局 | richtext + cards + callout + gallery |
| #s5 | 五、壁垒与组队 | richtext + cards + gallery |
| #quotes | 金句摘录 | cards |
| #feedback | 点赞 / 留言 | feedback（api/like、api/feedback） |

## 维护

- 改文案只动 `data/`；主题在 `assets/css/site.css` `:root`（纸感暖调 + 深松绿）
- 作者预告的「Codex 四条路线实操拆解」发布后，重跑 `fetch_link.sh` 增补新章节，并到 `/p/nana-codex-ai/changelog` 记一笔
- 独立部署：`bash scripts/export_site.sh nana-codex-ai`
