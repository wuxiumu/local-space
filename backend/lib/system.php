<?php
// 跨平台本机运行状态采集模块（支持 macOS / Linux / Windows 降级，毫秒级响应）

function sys_format_bytes(float $bytes): string {
    if ($bytes < 0) $bytes = 0;
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    $dec = $i >= 3 ? 2 : ($i >= 1 ? 1 : 0);
    return round($bytes, $dec) . ' ' . $units[$i];
}

function sys_format_uptime(int $sec): string {
    if ($sec <= 0) return '--';
    if ($sec < 60) return $sec . ' 秒';
    $days = intdiv($sec, 86400);
    $hours = intdiv($sec % 86400, 3600);
    $mins = intdiv($sec % 3600, 60);
    $parts = [];
    if ($days > 0) $parts[] = $days . '天';
    if ($hours > 0 || $days > 0) $parts[] = $hours . '小时';
    $parts[] = $mins . '分';
    return implode(' ', $parts);
}

function sys_detect_interface(): array {
    if (PHP_OS_FAMILY === 'Darwin') {
        $candidates = [
            'en0' => 'Wi-Fi (en0)',
            'en1' => '有线/扩展 (en1)',
            'en2' => '有线/扩展 (en2)',
        ];
        foreach ($candidates as $iface => $label) {
            $ip = trim((string)@shell_exec('/usr/sbin/ipconfig getifaddr ' . escapeshellarg($iface) . ' 2>/dev/null'));
            if ($ip !== '' && $ip !== '127.0.0.1') {
                return ['iface' => $iface, 'label' => $label, 'ip' => $ip];
            }
        }
    } elseif (PHP_OS_FAMILY === 'Linux') {
        $route = trim((string)@shell_exec("ip route get 1.1.1.1 2>/dev/null"));
        if (preg_match('/dev\s+(\S+).*src\s+([0-9.]+)/', $route, $m)) {
            return ['iface' => $m[1], 'label' => 'NIC (' . $m[1] . ')', 'ip' => $m[2]];
        }
        return ['iface' => 'eth0', 'label' => 'Linux LAN', 'ip' => detect_lan_ip()];
    }
    return ['iface' => 'lan', 'label' => PHP_OS_FAMILY . ' LAN', 'ip' => detect_lan_ip()];
}

function sys_collect_memory_darwin(int $totalBytes): array {
    $raw = (string)@shell_exec('/usr/bin/vm_stat 2>/dev/null');
    $pageSize = 16384;
    if (preg_match('/page size of (\d+) bytes/i', $raw, $m)) {
        $pageSize = max(4096, (int)$m[1]);
    }
    $pages = [];
    foreach (explode("\n", $raw) as $line) {
        if (preg_match('/^([^:]+):\s+(\d+)\./', trim($line), $m)) {
            $pages[strtolower(trim($m[1]))] = (int)$m[2];
        }
    }

    $wired = ($pages['pages wired down'] ?? 0) * $pageSize;
    $compressed = ($pages['pages occupied by compressor'] ?? 0) * $pageSize;
    $active = ($pages['pages active'] ?? 0) * $pageSize;
    $inactive = ($pages['pages inactive'] ?? 0) * $pageSize;
    $purgeable = ($pages['pages purgeable'] ?? 0) * $pageSize;
    $anon = ($pages['anonymous pages'] ?? 0) * $pageSize;
    $fileBacked = ($pages['file-backed pages'] ?? 0) * $pageSize;

    $app = $anon > 0 ? max(0, $anon - $purgeable) : $active;
    $used = $app + $wired + $compressed;
    if ($totalBytes > 0 && $used > $totalBytes) $used = $totalBytes;
    $free = $totalBytes > 0 ? max(0, $totalBytes - $used) : (($pages['pages free'] ?? 0) * $pageSize);
    $pct = $totalBytes > 0 ? round(($used / $totalBytes) * 100, 1) : 0.0;

    return [
        'total_bytes' => $totalBytes,
        'used_bytes' => $used,
        'free_bytes' => $free,
        'app_bytes' => $app,
        'wired_bytes' => $wired,
        'compressed_bytes' => $compressed,
        'cached_bytes' => $fileBacked > 0 ? $fileBacked : $inactive,
        'used_pct' => $pct,
        'labels' => ['应用', '联动', '压缩'],
        'note' => 'macOS 活动监视器口径',
        'total_text' => sys_format_bytes($totalBytes),
        'used_text' => sys_format_bytes($used),
        'free_text' => sys_format_bytes($free),
        'app_text' => sys_format_bytes($app),
        'wired_text' => sys_format_bytes($wired),
        'compressed_text' => sys_format_bytes($compressed),
    ];
}

function sys_collect_memory_linux(): array {
    $raw = is_readable('/proc/meminfo') ? (string)@file_get_contents('/proc/meminfo') : '';
    $kv = [];
    foreach (explode("\n", $raw) as $line) {
        if (preg_match('/^([^:]+):\s+(\d+)\s*kB/i', trim($line), $m)) {
            $kv[$m[1]] = (int)$m[2] * 1024;
        }
    }
    $total = $kv['MemTotal'] ?? 0;
    $avail = $kv['MemAvailable'] ?? (($kv['MemFree'] ?? 0) + ($kv['Buffers'] ?? 0) + ($kv['Cached'] ?? 0));
    $used = max(0, $total - $avail);
    $cached = ($kv['Buffers'] ?? 0) + ($kv['Cached'] ?? 0);
    $slab = $kv['Slab'] ?? 0;
    $app = max(0, $used - $slab);
    $pct = $total > 0 ? round(($used / $total) * 100, 1) : 0.0;

    return [
        'total_bytes' => $total,
        'used_bytes' => $used,
        'free_bytes' => $avail,
        'app_bytes' => $app,
        'wired_bytes' => $slab,
        'compressed_bytes' => 0,
        'cached_bytes' => $cached,
        'used_pct' => $pct,
        'labels' => ['进程', '内核 Slab', '缓存'],
        'note' => '/proc/meminfo 实时口径',
        'total_text' => sys_format_bytes($total),
        'used_text' => sys_format_bytes($used),
        'free_text' => sys_format_bytes($avail),
        'app_text' => sys_format_bytes($app),
        'wired_text' => sys_format_bytes($slab),
        'compressed_text' => sys_format_bytes($cached),
    ];
}

function sys_collect_battery(): array {
    if (PHP_OS_FAMILY === 'Darwin') {
        $raw = (string)@shell_exec('/usr/bin/pmset -g batt 2>/dev/null');
        if (trim($raw) === '') {
            return ['has_battery' => false, 'source' => '交流电源', 'pct' => null, 'state' => 'ac', 'state_label' => '直连供电', 'remaining' => ''];
        }
        $source = stripos($raw, 'Battery Power') !== false ? '电池供电' : '外接电源';
        if (!preg_match('/(\d+)%;\s*([^;]+);\s*([^\n]+)/', $raw, $m)) {
            return ['has_battery' => false, 'source' => $source, 'pct' => null, 'state' => 'ac', 'state_label' => '直连供电', 'remaining' => ''];
        }
        $pct = (int)$m[1];
        $stateRaw = strtolower(trim($m[2]));
        $remRaw = trim(preg_replace('/\s+present:.*$/i', '', $m[3]));
        $stateMap = [
            'charging' => '充电中',
            'charged' => '已充满',
            'discharging' => '放电中',
            'finishing charge' => '即将充满',
            'ac attached; not charging' => '接电未充电',
        ];
        $remaining = '';
        if (preg_match('/(\d+):(\d+)\s+remaining/i', $remRaw, $rm)) {
            $h = (int)$rm[1];
            $min = (int)$rm[2];
            $remaining = ($h > 0 ? $h . '小时' : '') . $min . '分钟';
        }
        return [
            'has_battery' => true,
            'source' => $source,
            'pct' => $pct,
            'state' => $stateRaw,
            'state_label' => $stateMap[$stateRaw] ?? $stateRaw,
            'remaining' => $remaining,
        ];
    }

    if (PHP_OS_FAMILY === 'Linux') {
        $bats = glob('/sys/class/power_supply/BAT*') ?: [];
        if ($bats && is_readable($bats[0] . '/capacity')) {
            $pct = (int)trim((string)@file_get_contents($bats[0] . '/capacity'));
            $st = strtolower(trim((string)@file_get_contents($bats[0] . '/status')));
            $map = ['charging' => '充电中', 'full' => '已充满', 'discharging' => '放电中', 'not charging' => '未充电'];
            return [
                'has_battery' => true,
                'source' => $st === 'discharging' ? '电池供电' : '外接电源',
                'pct' => $pct,
                'state' => $st,
                'state_label' => $map[$st] ?? $st,
                'remaining' => '',
            ];
        }
    }

    return ['has_battery' => false, 'source' => '服务器/交流电源', 'pct' => null, 'state' => 'ac', 'state_label' => '直连供电', 'remaining' => ''];
}

function sys_storage_stats(): array {
    $files = 0;
    $dirs = 0;
    $bytes = 0;
    if (is_dir(STORAGE_DIR)) {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(STORAGE_DIR, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $item) {
            $name = $item->getFilename();
            if ($name !== '' && $name[0] === '.') continue;
            if ($item->isDir()) {
                $dirs++;
            } elseif ($item->isFile()) {
                $files++;
                $bytes += (int)$item->getSize();
            }
        }
    }
    return [
        'files' => $files,
        'dirs' => $dirs,
        'bytes' => $bytes,
        'size_text' => sys_format_bytes($bytes),
    ];
}

function sys_sites_stats(bool $force = false): array {
    $cacheFile = DATA_DIR . '/sites-stats-cache.json';
    if (!$force && is_file($cacheFile)) {
        $age = time() - (int)@filemtime($cacheFile);
        if ($age >= 0 && $age < 30) {
            $cached = json_decode((string)@file_get_contents($cacheFile), true);
            if (is_array($cached) && isset($cached['sites_count'])) {
                return $cached;
            }
        }
    }

    $root = ROOT_DIR . '/sites';
    $imgExts = ['svg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'ico', 'avif', 'bmp', 'heic'];
    $vidExts = ['mp4', 'mov', 'webm', 'mkv', 'm4v', 'avi', 'flv', 'ts'];

    $sitesCount = 0;
    $totalFiles = 0;
    $totalBytes = 0;
    $imgCount = 0; $imgBytes = 0;
    $vidCount = 0; $vidBytes = 0;
    $otherCount = 0; $otherBytes = 0;

    if (is_dir($root)) {
        foreach (scandir($root) ?: [] as $name) {
            if ($name === '' || $name[0] === '.' || $name[0] === '_') continue;
            $dir = "$root/$name";
            if (!is_file("$dir/site.json")) continue;
            $sitesCount++;
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($it as $item) {
                if (!$item->isFile()) continue;
                $bn = $item->getFilename();
                if ($bn !== '' && $bn[0] === '.') continue;
                $sz = (int)$item->getSize();
                $ext = strtolower(pathinfo($bn, PATHINFO_EXTENSION));
                $totalFiles++;
                $totalBytes += $sz;
                if (in_array($ext, $imgExts, true)) {
                    $imgCount++;
                    $imgBytes += $sz;
                } elseif (in_array($ext, $vidExts, true)) {
                    $vidCount++;
                    $vidBytes += $sz;
                } else {
                    $otherCount++;
                    $otherBytes += $sz;
                }
            }
        }
    }

    $pct = static fn(int $part): float => $totalBytes > 0 ? round(($part / $totalBytes) * 100, 1) : 0.0;
    $stats = [
        'sites_count' => $sitesCount,
        'total_files' => $totalFiles,
        'total_bytes' => $totalBytes,
        'total_text'  => sys_format_bytes($totalBytes),
        'images' => [
            'count' => $imgCount,
            'bytes' => $imgBytes,
            'size_text' => sys_format_bytes($imgBytes),
            'pct' => $pct($imgBytes),
        ],
        'videos' => [
            'count' => $vidCount,
            'bytes' => $vidBytes,
            'size_text' => sys_format_bytes($vidBytes),
            'pct' => $pct($vidBytes),
        ],
        'others' => [
            'count' => $otherCount,
            'bytes' => $otherBytes,
            'size_text' => sys_format_bytes($otherBytes),
            'pct' => $pct($otherBytes),
        ],
    ];

    if (is_dir(DATA_DIR)) {
        @file_put_contents($cacheFile, json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    return $stats;
}

function sys_sites_count(): int {
    return (int)(sys_sites_stats()['sites_count'] ?? 0);
}

function sys_collect_status(bool $force = false): array {
    $cfg = function_exists('site_config') ? site_config() : [];

    $cpuBrand = php_uname('m');
    $hwModel = php_uname('m');
    $cores = 1;
    $uptimeSec = 0;
    $bootAt = '';
    $osLabel = PHP_OS_FAMILY . ' ' . php_uname('r');
    $osBuild = '';
    $memory = [
        'total_bytes' => 0, 'used_bytes' => 0, 'free_bytes' => 0,
        'app_bytes' => 0, 'wired_bytes' => 0, 'compressed_bytes' => 0, 'cached_bytes' => 0,
        'used_pct' => 0, 'labels' => ['应用', '系统', '其他'], 'note' => '通用模式',
        'total_text' => '--', 'used_text' => '--', 'free_text' => '--',
        'app_text' => '--', 'wired_text' => '--', 'compressed_text' => '--',
    ];

    if (PHP_OS_FAMILY === 'Darwin') {
        $sysctlRaw = trim((string)@shell_exec('/usr/sbin/sysctl -n machdep.cpu.brand_string hw.model hw.ncpu hw.memsize kern.boottime 2>/dev/null'));
        $lines = $sysctlRaw !== '' ? explode("\n", $sysctlRaw) : [];
        $cpuBrand = trim((string)($lines[0] ?? 'Apple Silicon'));
        $hwModel = trim((string)($lines[1] ?? php_uname('m')));
        $cores = max(1, (int)($lines[2] ?? 1));
        $memTotal = max(0, (int)($lines[3] ?? 0));
        if (preg_match('/sec\s*=\s*(\d+)/', (string)($lines[4] ?? ''), $m)) {
            $bootTs = (int)$m[1];
            $uptimeSec = max(0, time() - $bootTs);
            $bootAt = date('Y-m-d H:i', $bootTs);
        }
        $swRaw = (string)@shell_exec('/usr/bin/sw_vers 2>/dev/null');
        $osName = 'macOS';
        $osVersion = php_uname('r');
        if (preg_match('/ProductName:\s*(.+)/', $swRaw, $m)) $osName = trim($m[1]);
        if (preg_match('/ProductVersion:\s*(.+)/', $swRaw, $m)) $osVersion = trim($m[1]);
        if (preg_match('/BuildVersion:\s*(.+)/', $swRaw, $m)) $osBuild = trim($m[1]);
        $osLabel = trim($osName . ' ' . $osVersion);
        $memory = sys_collect_memory_darwin($memTotal);
    } elseif (PHP_OS_FAMILY === 'Linux') {
        if (is_readable('/proc/cpuinfo')) {
            $ci = (string)@file_get_contents('/proc/cpuinfo');
            if (preg_match('/model name\s*:\s*(.+)/i', $ci, $m)) $cpuBrand = trim($m[1]);
            $cnt = preg_match_all('/^processor\s*:/m', $ci);
            if ($cnt > 0) $cores = (int)$cnt;
        }
        if (is_readable('/proc/uptime')) {
            $parts = explode(' ', trim((string)@file_get_contents('/proc/uptime')));
            $uptimeSec = max(0, (int)floor((float)($parts[0] ?? 0)));
            if ($uptimeSec > 0) $bootAt = date('Y-m-d H:i', time() - $uptimeSec);
        }
        if (is_readable('/etc/os-release')) {
            $osr = (string)@file_get_contents('/etc/os-release');
            if (preg_match('/PRETTY_NAME="?([^"\n]+)"?/', $osr, $m)) $osLabel = trim($m[1]);
        }
        if (is_readable('/sys/devices/virtual/dmi/id/product_name')) {
            $hwModel = trim((string)@file_get_contents('/sys/devices/virtual/dmi/id/product_name')) ?: $hwModel;
        }
        $memory = sys_collect_memory_linux();
    }

    // 负载
    $loads = function_exists('sys_getloadavg') ? (sys_getloadavg() ?: [0.0, 0.0, 0.0]) : [0.0, 0.0, 0.0];
    $load1 = round((float)$loads[0], 2);
    $load5 = round((float)$loads[1], 2);
    $load15 = round((float)$loads[2], 2);
    $loadRatio = round($load1 / max(1, $cores), 2);
    $loadPct = round(min(100, ($load1 / max(1, $cores)) * 100), 1);
    $loadLevel = $loadRatio < 0.7 ? '流畅' : ($loadRatio < 1.25 ? '适中' : '高负载');

    // 磁盘空间
    $diskMount = (PHP_OS_FAMILY === 'Darwin' && is_dir('/System/Volumes/Data')) ? '/System/Volumes/Data' : ROOT_DIR;
    $diskTotal = (float)@disk_total_space($diskMount);
    $diskFree = (float)@disk_free_space($diskMount);
    $diskUsed = max(0.0, $diskTotal - $diskFree);
    $diskPct = $diskTotal > 0 ? round(($diskUsed / $diskTotal) * 100, 1) : 0.0;

    $battery = sys_collect_battery();
    $net = sys_detect_interface();
    $storage = sys_storage_stats();
    $sitesStats = sys_sites_stats($force);

    $host = gethostname() ?: 'LocalHost';
    $port = (int)($_SERVER['SERVER_PORT'] ?? 80);
    $smbEnabled = (bool)($cfg['smb_enabled'] ?? true);
    $smbShare = trim((string)($cfg['smb_share'] ?? 'Sites'));
    $smbUrl = ($smbEnabled && $smbShare !== '') ? ('smb://' . $net['ip'] . '/' . $smbShare) : '';

    return [
        'ok' => true,
        'timestamp' => time(),
        'server_time' => date('Y-m-d H:i:s'),
        'host' => [
            'name' => $host,
            'platform' => PHP_OS_FAMILY,
            'model' => $hwModel,
            'arch' => php_uname('m'),
            'os' => $osLabel,
            'build' => $osBuild,
            'kernel' => php_uname('r'),
            'uptime_sec' => $uptimeSec,
            'uptime_text' => sys_format_uptime($uptimeSec),
            'boot_at' => $bootAt,
        ],
        'cpu' => [
            'brand' => $cpuBrand,
            'cores' => $cores,
            'load1' => $load1,
            'load5' => $load5,
            'load15' => $load15,
            'load_ratio' => $loadRatio,
            'load_pct' => $loadPct,
            'level' => $loadLevel,
        ],
        'memory' => $memory,
        'disk' => [
            'mount' => $diskMount,
            'total_bytes' => $diskTotal,
            'used_bytes' => $diskUsed,
            'free_bytes' => $diskFree,
            'used_pct' => $diskPct,
            'total_text' => sys_format_bytes($diskTotal),
            'used_text' => sys_format_bytes($diskUsed),
            'free_text' => sys_format_bytes($diskFree),
        ],
        'battery' => $battery,
        'network' => [
            'ip' => $net['ip'],
            'iface' => $net['iface'],
            'iface_label' => $net['label'],
            'url' => site_url(),
            'smb' => $smbUrl,
            'smb_enabled' => $smbEnabled && $smbShare !== '',
            'port' => $port,
        ],
        'service' => [
            'php_version' => PHP_VERSION,
            'sapi' => PHP_SAPI,
            'sites_count' => $sitesStats['sites_count'],
            'sites_stats' => $sitesStats,
            'storage' => $storage,
        ],
    ];
}
