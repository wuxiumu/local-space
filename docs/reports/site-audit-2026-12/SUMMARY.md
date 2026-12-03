# 站点批量质检优化报告 · 2026-12-02

- 工具链：`bl text chat`（qwen3.8-max，enable-search=false，temperature=0.3）+ 本地确定性审计 + 精确补丁应用
- 站点数：41；成功 41；应用补丁 128 个；跳过补丁 1 个；文案更新 40 站

| 站点 | 状态 | 3 个问题 | 补丁 应用/跳过 | 文案 |
|---|---|---|---|---|
| _template | ok | site.json 的 desc 结尾无标点，作为搜索摘要或社交卡片描述时观；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞页面渲染 | 3/0 | ✔ |
| ai-intel-hub | ok | layout.php 缺少 Open Graph 标签、favicon 与 ；site.js 同步加载阻塞首屏渲染；data/content.json 引用的 hero.cover 路径不存在 | 3/0 | ✔ |
| ai-management | ok | site.json 的 desc 写死「3000 个 Agent」，内容增长；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| ai-qihao | ok | site.json desc 结尾无标点，搜索摘要观感差；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| ai-supermarket | ok | site.json 的 title 31字、desc 125字均超长，浏览器；layout.php 缺少 og:title/og:description/；site.js 同步加载阻塞首屏渲染 | 4/0 | ✔ |
| aihow | ok | layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染；CHANGES.md 最新记录 v0.2.2 与 site.json ver | 2/0 | ✔ |
| alexfinn-dots-pm | ok | site.json 标题 29 字偏长，浏览器标签与搜索结果会被截断；layout.php 缺少 favicon、og:title、og:desc；data/content.json 中 takeaways 卡片描述里的 G | 4/0 | ✔ |
| alien-science-sales | ok | site.json desc 结尾缺少句号，作为搜索摘要展示不完整；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染，且文件首行注释误写为「穿搭衣影解读站」 | 4/0 | ✔ |
| bigwave-post | ok | site.json 的 title 长达34字且含易失真的具体数字，浏览器标；layout.php 缺少 og:title、og:description、；layout.php 底部同步加载 site.js 阻塞页面渲染 | 3/0 | ✔ |
| eternityspring-skit-skill | ok | site.json 的 title 长达 32 字，浏览器标签与搜索结果会被；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| flatwhite-post | ok | site.json title 35字过长，浏览器标签与搜索结果会被截断；layout.php 缺少 og:title/og:type/og:desc；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| fokki-amplify-output | ok | site.json 的 title 长达 29 字，超出浏览器标签与搜索结果；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| huangxiaoyu0825 | ok | site.json 的 desc 结尾无标点，作为搜索摘要或社交卡片描述时观；layout.php 缺少 og:title、og:description、；layout.php 底部 site.js 为同步加载，阻塞页面渲染 | 3/0 | ✔ |
| img2video-face-lock | ok | site.json 与 content.json 的 title 长达33字；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染 | 4/0 | ✔ |
| jarvist-post | ok | site.json title 38字过长，浏览器标签与搜索结果会被截断；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| jasonyu-x-growth | ok | layout.php 缺少 og:title、og:description、；layout.php 无 favicon 链接导致浏览器请求 /favico；site.js 同步加载阻塞页面渲染 | 2/0 | ✔ |
| jimeng-480p-first | ok | site.json 的 title 长达 37 字，浏览器标签与搜索结果会被；layout.php 缺少 favicon、Open Graph 及 the；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| keep-thinking | ok | site.json 的 desc 写死了「8 条铁律」，内容增长后会失真且结；layout.php 缺少 og:title、og:description、；layout.php 底部同步加载 site.js 阻塞页面渲染 | 3/0 | ✔ |
| khazix-agent-platform | ok | site.json 的 title 长达 38 字，浏览器标签与搜索结果会被；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| kling-true-cost | ok | site.json 与 content.json 的 title 长达 43；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞页面渲染 | 4/0 | ✔ |
| muse-video-guide | ok | site.json 的 desc 写死「10 个坑」且结尾无标点，内容增长后；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| nana-codex-ai | ok | layout.php 缺少 Open Graph 标签、favicon 与 ；site.js 同步加载阻塞首屏渲染，且文件注释误写为「穿搭衣影解读站交互」；data/content.json 中 gallery 图片对象缺 alt  | 3/0 | ✔ |
| oil-studio-skills | ok | site.json 的 title 与 desc 写死「3 个」且过长，内容；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| opus-jimeng-cli | ok | site.json 的 title 长达 37 字，浏览器标签与搜索结果会被；layout.php 缺少 favicon、og:title、og:desc；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| parent-meeting-ppt | ok | layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染，且文件首行注释误写为「穿搭衣影解读站」；data/content.json gallery 图片对象缺 alt 文本 | 5/0 | ✔ |
| personal-ai-assistant | ok | 站点缺少 site.json 导致解析失败，无法加载内容与元数据；站点缺少 README.md，不符合新站点说明模板约定；layout.php 缺少 SEO meta（og:title、og:des | 0/1 |  |
| riona-post | ok | site.json 的 title 长达 46 字且含写死的「10 个」，浏；layout.php 缺少 og:title、og:description、；layout.php 底部 site.js 同步加载阻塞渲染 | 4/0 | ✔ |
| seedance-storyboard | ok | site.json title 41字过长，浏览器标签与搜索结果会被截断；layout.php 缺少 favicon、og:title、og:desc；layout.php 同步加载 site.js 阻塞首屏渲染 | 3/0 | ✔ |
| sell-services-not-skills | ok | site.json title 33字过长，浏览器标签与搜索结果会被截断；layout.php 缺少 og:title/og:description、；data/content.json 引用了不存在的站内资源 img/cove | 4/0 | ✔ |
| shadow-outfit-skill | ok | layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染；data/content.json gallery 三张图片对象缺 alt  | 3/0 | ✔ |
| siwusu-ai-interview | ok | site.json title 29字偏长，浏览器标签与搜索结果会被截断；layout.php 缺少 favicon、og:title、og:desc；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| slash1sol-blender-animation | ok | site.json title 42字过长，浏览器标签与搜索结果会被截断；layout.php 缺少 favicon、og:title、og:desc；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| sleep-hist-ai | ok | site.json 的 desc 结尾无标点，作为搜索摘要观感不完整；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞渲染，且首行注释误写为「穿搭衣影解读站」与本站内 | 4/0 | ✔ |
| su-learning-map | ok | site.json 的 desc 长达 127 字，超出社交分享与搜索引擎摘；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| video-4skills | ok | site.json 的 desc 结尾缺少句号，作为搜索摘要展示不完整；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染，且注释残留其他站点名称 | 4/0 | ✔ |
| x-three-column-validation | ok | site.json 的 title 长达36字且含写死的「5条」数量，浏览器；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞页面渲染 | 3/0 | ✔ |
| xianyu-dev-pricing | ok | site.json title 53字过长，浏览器标签与搜索结果会被截断；layout.php 缺少 favicon、og:title、og:desc；site.js 同步加载阻塞首屏渲染 | 3/0 | ✔ |
| xianyu-poster-pricing | ok | site.json 的 title 长达 40 字，浏览器标签和搜索结果会被；layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞页面渲染 | 3/0 | ✔ |
| xianyu-sell-results | ok | site.json title 长达41字，浏览器标签与搜索结果会被截断；layout.php 缺少 favicon、og:title、og:desc；site.js 同步加载阻塞页面渲染 | 3/0 | ✔ |
| xianyu-system | ok | layout.php 缺少 og:title、og:description、；site.js 同步加载阻塞首屏渲染；source.php 中作者头像 img 的 alt 为空字符串，无障碍审计 | 3/0 | ✔ |
| zhihu-gua | ok | layout.php 缺少 Open Graph 标签，社交分享无卡片；layout.php 无 favicon 导致浏览器请求 /favicon.；site.js 同步加载阻塞首屏渲染 | 2/0 | ✔ |

## 复检与人工修正（批后审计）

- 全量 `php -l`：0 失败；全部 site.json / content.json：JSON 有效；`status: draft` 无一被改
- 回滚 2 处 content.json 回归（`proto_res` 自动拼 assets/ 的语义被误判，含审计脚本同源 bug 已修）：
  ai-intel-hub hero.cover、sell-services-not-skills hero.cover
- 修正 10 处 favicon 路径（补丁写了 `proto_url('img/…')`/约定文件名但不存在，统一改为实际存在的 assets/img 文件）
- 附带修复历史断链：shadow-outfit-skill data/source.json 引用从未抓取的 media/avatar.jpg，已删除引用
- 最终线上全量冒烟：39 个可路由页面 200，og 标签齐、site.js 全 defer、页面引用的站内资源 0 个 404
