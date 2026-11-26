<?php
// 局域网 IP 探测：Wi-Fi(en0) 优先，其次有线(en1/en2)，最后回退主机名解析

function detect_lan_ip(): string {
    $ip = trim((string)@shell_exec('/usr/sbin/ipconfig getifaddr en0 2>/dev/null'));
    if ($ip === '') $ip = trim((string)@shell_exec('/usr/sbin/ipconfig getifaddr en1 2>/dev/null'));
    if ($ip === '') $ip = trim((string)@shell_exec('/usr/sbin/ipconfig getifaddr en2 2>/dev/null'));
    if ($ip === '') $ip = getHostByName(getHostName());
    return ($ip && $ip !== '127.0.0.1') ? $ip : '127.0.0.1';
}

function site_url(): string {
    return 'http://' . detect_lan_ip() . '/';
}
