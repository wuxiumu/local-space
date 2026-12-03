<?php
// 跨平台局域网 IP 探测：macOS / Linux / 通用主机名回退

function detect_lan_ip(): string {
    if (PHP_OS_FAMILY === 'Darwin') {
        foreach (['en0', 'en1', 'en2'] as $iface) {
            $ip = trim((string)@shell_exec('/usr/sbin/ipconfig getifaddr ' . escapeshellarg($iface) . ' 2>/dev/null'));
            if ($ip !== '' && $ip !== '127.0.0.1') return $ip;
        }
    } elseif (PHP_OS_FAMILY === 'Linux') {
        $raw = trim((string)@shell_exec("hostname -I 2>/dev/null"));
        if ($raw !== '') {
            foreach (preg_split('/\s+/', $raw) ?: [] as $cand) {
                if (filter_var($cand, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && strpos($cand, '127.') !== 0) {
                    return $cand;
                }
            }
        }
        $route = trim((string)@shell_exec("ip route get 1.1.1.1 2>/dev/null | awk '{for(i=1;i<=NF;i++) if(\$i==\"src\") {print \$(i+1); exit}}'"));
        if (filter_var($route, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return $route;
        }
    }
    $ip = gethostbyname((string)gethostname());
    return ($ip && $ip !== '127.0.0.1' && filter_var($ip, FILTER_VALIDATE_IP)) ? $ip : '127.0.0.1';
}

function site_url(): string {
    if (function_exists('site_config')) {
        $cfg = site_config();
        $pub = trim((string)($cfg['public_url'] ?? ''));
        if ($pub !== '') return rtrim($pub, '/') . '/';
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $port = (int)($_SERVER['SERVER_PORT'] ?? 80);
    $portPart = (($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443) || $port === 0) ? '' : (':' . $port);
    return $scheme . '://' . detect_lan_ip() . $portPart . '/';
}
