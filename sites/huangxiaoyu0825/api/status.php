<?php
// 数据监控接口：返回归档状态快照，供监控页轮询判断“数据是否已更新”
// 只读：不写 state；更新检测依据 = 数据文件 mtime/大小/行数 + sync-state 游标，任一变化即视为有新同步
require_once dirname(__DIR__) . '/lib.php';

$file = "$site[dir]/data/posts.jsonl";
$state = hx_sync_state($site);
$stat = is_file($file) ? stat($file) : false;

$lines = 0;
if ($stat) {
    $fh = fopen($file, 'rb');
    while (!feof($fh)) $lines += substr_count(fread($fh, 1 << 20), "\n");
    fclose($fh);
}

$hoursSinceSync = null;
if (!empty($state['synced_at_utc'])) {
    $hoursSinceSync = round((time() - (new DateTimeImmutable((string)$state['synced_at_utc']))->getTimestamp()) / 3600, 1);
}
$hoursSinceNewest = null;
if (!empty($state['newest_created_at_utc'])) {
    $hoursSinceNewest = round((time() - (new DateTimeImmutable((string)$state['newest_created_at_utc']))->getTimestamp()) / 3600, 1);
}

return [
    'signature' => $state['newest_post_id'] . ':' . $lines . ':' . ($stat ? $stat['mtime'] : 0),
    'collected_count' => $lines,
    'profile_tweet_count' => (int)($state['profile_tweet_count'] ?? 0),
    'count_gap' => (int)($state['count_gap'] ?? 0),
    'synced_at' => (string)($state['synced_at'] ?? ''),
    'hours_since_sync' => $hoursSinceSync,
    'newest_post_id' => (string)($state['newest_post_id'] ?? ''),
    'newest_created_at' => (string)($state['newest_created_at'] ?? ''),
    'hours_since_newest_post' => $hoursSinceNewest,
    'oldest_post_id' => (string)($state['oldest_post_id'] ?? ''),
    'types' => (array)($state['types'] ?? []),
    'comments' => [
        'fetched_posts' => (int)($state['comments_coverage']['posts_comments_fetched'] ?? 0),
        'with_reply_count' => (int)($state['comments_coverage']['posts_with_reply_count_gt_0'] ?? 0),
        'collected' => (int)($state['comments_coverage']['comments_collected'] ?? 0),
    ],
    'media' => [
        'files' => (int)($state['media']['files_in_media_dir'] ?? 0),
        'dir' => is_dir("$site[dir]/data/media") ? count(glob("$site[dir]/data/media/*") ?: []) : 0,
    ],
    'data_file' => $stat ? ['size' => (int)$stat['size'], 'mtime' => (int)$stat['mtime'], 'mtime_text' => date('Y-m-d H:i:s', (int)$stat['mtime'])] : null,
    'source' => 'https://x.com/huangxiaoyu0825',
    'incremental_hint' => (array)($state['incremental_hint'] ?? []),
];
