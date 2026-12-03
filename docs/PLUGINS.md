# 首页插件化开发与 AI 协作指南 (`docs/PLUGINS.md`)

本项目首页完全采用**插件包驱动**架构。每个首页模块都是 `plugins/<id>/` 下的一个独立目录包，包含纯 HTML + JS + CSS + 可选 PHP 接口 + Markdown 说明，可直接修改、热生效、并在后台一键打包成 `.zip` 下载与分享。

## 1. 标准插件包结构

```text
plugins/<plugin-id>/
├── plugin.json    # 必需：插件清单（id / 名称 / 版本 / 插槽 / 权重 / 开关 / 默认配置 / ai_hint）
├── README.md      # 推荐：Markdown 说明文档与 AI 修改提示（后台用 Marked.js 渲染）
├── view.html      # 可选：前端 HTML 视图片段
├── style.css      # 可选：插件样式（建议加统一类名前缀，避免样式污染）
├── script.js      # 可选：前端脚本，向 window.SpaceHost.registerPlugin(id, handler) 注册
└── api.php        # 可选：插件专属 PHP JSON 接口（必须 return 数组或函数，禁止直接 echo）
```

> 命名规则：`<plugin-id>` 仅允许小写字母、数字和连字符（`^[a-z0-9][a-z0-9-]{0,63}$`），下划线开头的目录会被引擎自动忽略。

## 2. 首页标准插槽地图（Slot Map）

首页 `public/index.html` 预置 4 个显式标注插槽，均带有 `data-plugin-slot="<slot>"` 属性：

| 插槽 ID | 中文位置 | DOM 选择器 | 默认挂载插件 | 适用场景 |
| --- | --- | --- | --- | --- |
| `nav-extra` | 顶部导航扩展位 | `[data-plugin-slot="nav-extra"]` | （空闲） | 顶栏轻量开关、通知徽标、快捷入口 |
| `dashboard` | 首屏大屏监控区 | `[data-plugin-slot="dashboard"]` | `system-monitor` | 本机/服务器运行监控、KPI 仪表盘、公告横幅 |
| `main` | 主内容展示区 | `[data-plugin-slot="main"]` | `site-catalog` | 图文卡片流、无限下拉列表、书签/知识库网格 |
| `footer-top` | 底部扩展工作区 | `[data-plugin-slot="footer-top"]` | `quick-workspace` | 快捷工具卡、开源文档、外部服务导航 |

## 3. 插件位标注模式（AI 精准定位器）

为了方便你把需要修改的模块直接告诉 AI，首页顶部导航栏提供 **「📍 插件位」** 按钮：

- 开启后，页面上每个插槽会出现黄色虚线边界与插槽 ID，每个插件顶部会浮现黑色标注条，标明 `plugins/<id>/`、插槽与排序权重。
- 点击标注条上的 **「复制路径给 AI」**，即可直接粘贴给 AI，例如：
  > 「请只修改 `plugins/site-catalog/`，给每张图文卡片增加收藏星标功能，状态存到 `plugins/site-catalog/api.php`。」
- 点击 **「下载 ZIP」** 可一键打包整个插件目录；点击 **「后台编辑」** 直接跳转 Tabler 后台并用 CodeMirror 打开源码。

## 4. 一键新建插件

```bash
bash scripts/new_plugin.sh my-widget "我的首页小组件" main
```

执行后刷新首页即可看到新插件挂载成功；打开 `/admin.html#plugins` 即可管理启停、调整插槽/权重、在线编辑代码或下载插件包。

## 5. 前端宿主 API (`window.SpaceHost`)

在 `plugins/<id>/script.js` 中注册：

```js
window.SpaceHost.registerPlugin('my-widget', {
  mount(ctx) {
    const { root, plugin, config, siteConfig, host } = ctx;
    // 调用本插件 PHP 接口：/api/plugin.php?action=call&id=my-widget&op=hello
    window.API.pluginCall('my-widget', 'hello', { foo: 'bar' });
    // 宿主通用能力：host.toast(msg) / host.copy(text) / host.on(evt, fn) / host.emit(evt, data)
    return () => {
      // 可选：卸载清理回调
    };
  },
});
```

### 已内置事件总线

- `nav:filter`：顶部固定搜索导航栏触发搜索/分类/类型/排序变化时发出 `{ q, category, type, sort }`
- `nav:reset`：内容区触发「重置筛选」时发出
- `catalog:filters` / `catalog:meta` / `catalog:count`：`site-catalog` 回传分类列表、站点数与命中数
- `system:updated`：`system-monitor` 刷新主机状态后广播给顶栏和其他插件

## 6. 后端接口规范 (`plugins/<id>/api.php`)

```php
<?php
// 严禁直接 echo，必须 return 数组或闭包 fn(string $op, array $params, array $plugin): array
return static function (string $op, array $params, array $plugin): array {
    return [
        'ok' => true,
        'op' => $op,
        'time' => date('c'),
    ];
};
```

## 7. 后台管理与打包分发

访问 `/admin.html`（基于本地化的开源 **Tabler** 框架）：
- 启停插件、调整插槽与权重（运行态覆盖保存在 `data/plugins-state.json`，不污染插件源码）
- 渲染查看每个插件的 `README.md`（本地 **Marked.js**）
- 语法高亮在线修改任意插件文件（本地 **CodeMirror 5**）
- 一键导出 `<id>-v<version>.zip` 压缩包，解压到任意另一台部署实例的 `plugins/` 目录即可复用。
