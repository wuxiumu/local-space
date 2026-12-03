<?php
/**
 * 通用站点默认配置（开源模板）
 *
 * 使用方式：
 *   1. 复制本文件为 config/site.php（已被 .gitignore 忽略）进行本地覆盖；
 *   2. 或直接在后台管理页面（/admin.html -> 系统配置）在线修改，自动写入 data/site-settings.json；
 *   3. 也支持通过环境变量覆盖：SPACE_TITLE、SPACE_SUBTITLE、SPACE_SMB_SHARE 等。
 */
return [
    // 站点基本标识
    'site_title'    => 'Local Space · 个人工作站与原型空间',
    'site_subtitle' => '开源自托管大屏工作台 · 插件化首页 · 局域网文件服务与原型站框架',
    'brand_mark'    => 'LS',
    'footer_note'   => 'Open Source Local Space · Pure HTML/JS/CSS + PHP · Plugin Powered',

    // 网络与共享配置
    'smb_enabled'   => true,
    'smb_share'     => 'Sites',      // 留空或关闭 smb_enabled 可隐藏 SMB 提示
    'public_url'    => '',           // 若部署在公网域名/反向代理下，可填写如 https://space.example.com/

    // 首页默认交互参数
    'page_size'         => 12,       // 图文卡片无限下拉每次加载条数
    'refresh_interval'  => 10,       // 系统监控大屏自动刷新秒数（0 表示默认关闭）
    'default_grid_cols' => 4,        // 默认大屏列数（3 或 4）
    'show_slot_markers' => false,    // 是否默认开启「插件位标注」模式（便于开发与 AI 定位）
];
