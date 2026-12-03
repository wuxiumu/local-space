# 主机运行状态大屏插件 (`system-monitor`)

- **插件目录**：`plugins/system-monitor/`
- **默认插槽**：`dashboard`（首屏大屏监控区）
- **依赖前端库**：`/assets/vendor/chartjs/chart.umd.min.js`（MIT，本地加载）

## 功能概览

1. **跨平台采集**：自动识别 macOS / Linux / Windows，展示主机名、系统版本、芯片/CPU 型号、核心数、运行时长与开机时间。
2. **实时 CPU 负载曲线**：复用开源 **Chart.js** 绘制最近 20 次采样的负载压力曲线。
3. **内存三段分布条**：清晰展示应用/联动(或内核 Slab)/压缩(或缓存)占比与可用内存。
4. **磁盘 & 文件库统计**：展示主卷已用/可用空间，以及 `storage/` 共享区文件数与体积。
5. **空间内容概览（媒体体积细分）**：一卡看清 `sites/` 原型站总数、文件总数、总体积，以及 **图片 / 视频 / 文档与代码** 各自的数量、体积与占比条。

## 文件组成

| 文件 | 作用 |
| --- | --- |
| `plugin.json` | 插件清单、插槽位置、默认配置项 |
| `view.html` | 大屏监控面板纯 HTML 结构 |
| `style.css` | 深空科技大屏样式与响应式断点 |
| `script.js` | 数据定时轮询、Chart.js 绘图、宿主事件通信 |
| `api.php` | 插件专属 PHP JSON 接口（转发 `sys_collect_status()`） |

## 配置项 (`plugin.json -> config`)

- `refresh_seconds`：自动刷新间隔秒数（默认 `10`，设 `0` 默认关闭自动刷新）
- `show_chart`：是否显示 Chart.js 负载趋势图（默认 `true`）
- `show_battery`：是否显示电源与电池卡片（无电池的云服务器可设为 `false`）
- `show_network`：是否显示局域网与 SMB 接入卡片（默认 `true`）
- `max_history_points`：趋势图保留的最大采样点数（默认 `20`）

## 给 AI 的快速修改提示

> 例：「请修改 `plugins/system-monitor/`，在监控大屏新增一张 Docker 容器状态卡，接口写在 `plugins/system-monitor/api.php`，视图加在 `view.html`，样式写在 `style.css`。」
