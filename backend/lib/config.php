<?php
// 通用站点配置加载与保存（合并顺序：site.example.php < site.php < 环境变量 < data/site-settings.json）

function site_config_defaults(): array {
    $file = ROOT_DIR . '/config/site.example.php';
    $cfg = is_file($file) ? (require $file) : [];
    return is_array($cfg) ? $cfg : [];
}

function site_settings_path(): string {
    return DATA_DIR . '/site-settings.json';
}

function site_config(): array {
    static $cache = null;
    if ($cache !== null) return $cache;

    $cfg = site_config_defaults();

    $localFile = ROOT_DIR . '/config/site.php';
    if (is_file($localFile)) {
        $local = require $localFile;
        if (is_array($local)) $cfg = array_merge($cfg, $local);
    }

    // 环境变量覆盖（便于 Docker / 云服务器部署）
    $envMap = [
        'SPACE_TITLE'        => 'site_title',
        'SPACE_SUBTITLE'     => 'site_subtitle',
        'SPACE_BRAND_MARK'   => 'brand_mark',
        'SPACE_FOOTER_NOTE'  => 'footer_note',
        'SPACE_SMB_SHARE'    => 'smb_share',
        'SPACE_PUBLIC_URL'   => 'public_url',
    ];
    foreach ($envMap as $envKey => $cfgKey) {
        $val = getenv($envKey);
        if ($val !== false && $val !== '') {
            $cfg[$cfgKey] = $val;
        }
    }
    $envSmb = getenv('SPACE_SMB_ENABLED');
    if ($envSmb !== false && $envSmb !== '') {
        $cfg['smb_enabled'] = !in_array(strtolower($envSmb), ['0', 'false', 'no', 'off'], true);
    }

    // 后台在线配置覆盖（最高优先级）
    $settingsFile = site_settings_path();
    if (is_file($settingsFile)) {
        $saved = json_decode((string)@file_get_contents($settingsFile), true);
        if (is_array($saved)) {
            $cfg = array_merge($cfg, $saved);
        }
    }

    // 数值边界归一化
    $cfg['page_size'] = max(4, min(60, (int)($cfg['page_size'] ?? 12)));
    $cfg['refresh_interval'] = max(0, min(300, (int)($cfg['refresh_interval'] ?? 10)));
    $cfg['default_grid_cols'] = in_array((int)($cfg['default_grid_cols'] ?? 4), [3, 4], true) ? (int)$cfg['default_grid_cols'] : 4;
    $cfg['smb_enabled'] = (bool)($cfg['smb_enabled'] ?? true);
    $cfg['show_slot_markers'] = (bool)($cfg['show_slot_markers'] ?? false);

    $cache = $cfg;
    return $cfg;
}

function site_config_save(array $input): array {
    $allowed = [
        'site_title'        => 'string',
        'site_subtitle'     => 'string',
        'brand_mark'        => 'string',
        'footer_note'       => 'string',
        'smb_enabled'       => 'bool',
        'smb_share'         => 'string',
        'public_url'        => 'string',
        'page_size'         => 'int',
        'refresh_interval'  => 'int',
        'default_grid_cols' => 'int',
        'show_slot_markers' => 'bool',
    ];

    $path = site_settings_path();
    $current = is_file($path) ? (json_decode((string)@file_get_contents($path), true) ?: []) : [];
    if (!is_array($current)) $current = [];

    foreach ($allowed as $key => $type) {
        if (!array_key_exists($key, $input)) continue;
        $val = $input[$key];
        if ($type === 'bool') {
            $current[$key] = filter_var($val, FILTER_VALIDATE_BOOLEAN);
        } elseif ($type === 'int') {
            $current[$key] = (int)$val;
        } else {
            $current[$key] = trim((string)$val);
        }
    }

    if (isset($current['brand_mark']) && $current['brand_mark'] !== '') {
        $current['brand_mark'] = mb_substr($current['brand_mark'], 0, 4);
    }
    if (isset($current['page_size'])) {
        $current['page_size'] = max(4, min(60, (int)$current['page_size']));
    }
    if (isset($current['refresh_interval'])) {
        $current['refresh_interval'] = max(0, min(300, (int)$current['refresh_interval']));
    }
    if (isset($current['default_grid_cols'])) {
        $current['default_grid_cols'] = ((int)$current['default_grid_cols'] === 3) ? 3 : 4;
    }

    if (!is_dir(DATA_DIR)) {
        @mkdir(DATA_DIR, 0775, true);
    }
    $ok = @file_put_contents($path, json_encode($current, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");
    if ($ok === false) {
        return ['ok' => false, 'msg' => '写入配置失败，请检查 data/ 目录写权限'];
    }
    return ['ok' => true, 'msg' => '配置已保存', 'config' => array_merge(site_config_defaults(), $current)];
}
