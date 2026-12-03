<?php
// task-inbox 插件后端接口：任务与灵感收集箱完整 CRUD（数据落在 data/task-inbox.json）

return static function (string $op, array $params, array $plugin): array {
    $dataFile = DATA_DIR . '/task-inbox.json';

    $loadAll = static function () use ($dataFile): array {
        if (!is_file($dataFile)) return [];
        $raw = @file_get_contents($dataFile);
        $arr = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($arr) ? array_values($arr) : [];
    };

    $saveAll = static function (array $items) use ($dataFile): bool {
        if (!is_dir(DATA_DIR)) @mkdir(DATA_DIR, 0777, true);
        return @file_put_contents(
            $dataFile,
            json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n",
            LOCK_EX
        ) !== false;
    };

    $detectSource = static function (string $url): string {
        if ($url === '') return '灵感笔记';
        $host = strtolower((string)(parse_url($url, PHP_URL_HOST) ?? ''));
        if (preg_match('/(^|\.)(x\.com|twitter\.com)$/', $host)) return 'X / Twitter';
        if (preg_match('/(^|\.)github\.com$/', $host)) return 'GitHub';
        if (preg_match('/(^|\.)zhihu\.com$/', $host)) return '知乎';
        if (preg_match('/(^|\.)bilibili\.com$/', $host)) return 'B站';
        if (preg_match('/(^|\.)(youtube\.com|youtu\.be)$/', $host)) return 'YouTube';
        if (preg_match('/(^|\.)mp\.weixin\.qq\.com$/', $host)) return '公众号';
        if (preg_match('/(^|\.)xiaohongshu\.com$/', $host)) return '小红书';
        return $host !== '' ? preg_replace('/^www\./', '', $host) : '链接';
    };

    $parseRawInput = static function (string $raw, string $url, string $note): array {
        $url = trim($url);
        $note = trim($note);
        $raw = trim($raw);

        // 支持把「链接 + 描述」整段粘贴在同一个框里，自动提取第一个 URL
        if ($raw !== '') {
            if ($url === '' && preg_match('~(https?://[^\s\x{3000}]+)~u', $raw, $m)) {
                $url = rtrim($m[1], '.,;:!?，。；：！？)）】」');
                $rest = trim(str_replace($m[1], '', $raw));
                if ($note === '') $note = $rest;
            } elseif ($note === '') {
                $note = $raw;
            }
        }
        if ($url !== '' && !preg_match('~^https?://~i', $url)) {
            if (preg_match('~^[a-z0-9.-]+\.[a-z]{2,}(/|$)~i', $url)) {
                $url = 'https://' . $url;
            }
        }
        return [$url, $note];
    };

    $normalizeTags = static function ($tags): array {
        if (is_array($tags)) {
            $arr = $tags;
        } else {
            $arr = preg_split('/[,，\s]+/u', trim((string)$tags), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        $clean = [];
        foreach ($arr as $t) {
            $t = trim((string)$t);
            if ($t !== '' && !in_array($t, $clean, true)) {
                $clean[] = mb_substr($t, 0, 24);
            }
            if (count($clean) >= 8) break;
        }
        return $clean;
    };

    $validStatus = static function (string $s): string {
        return in_array($s, ['todo', 'doing', 'done'], true) ? $s : 'todo';
    };

    $validPriority = static function (string $p): string {
        return in_array($p, ['high', 'normal', 'low'], true) ? $p : 'normal';
    };

    $buildCounts = static function (array $items): array {
        $counts = ['all' => count($items), 'todo' => 0, 'doing' => 0, 'done' => 0];
        foreach ($items as $it) {
            $st = (string)($it['status'] ?? 'todo');
            if (isset($counts[$st])) $counts[$st]++;
        }
        return $counts;
    };

    switch ($op) {
        case 'list':
        case 'default': {
            $items = $loadAll();
            $counts = $buildCounts($items);

            $status = trim((string)($params['status'] ?? 'all'));
            $q = trim((string)($params['q'] ?? ''));

            $filtered = array_values(array_filter($items, static function (array $it) use ($status, $q): bool {
                if ($status !== '' && $status !== 'all' && ($it['status'] ?? 'todo') !== $status) {
                    return false;
                }
                if ($q !== '') {
                    $hay = mb_strtolower(implode(' ', [
                        (string)($it['url'] ?? ''),
                        (string)($it['note'] ?? ''),
                        (string)($it['source'] ?? ''),
                        implode(' ', (array)($it['tags'] ?? [])),
                        (string)($it['created_at'] ?? ''),
                    ]));
                    $toks = preg_split('/\s+/u', mb_strtolower($q), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    foreach ($toks as $t) {
                        if (mb_strpos($hay, $t) === false) return false;
                    }
                }
                return true;
            }));

            return [
                'ok' => true,
                'items' => $filtered,
                'counts' => $counts,
            ];
        }

        case 'create': {
            [$url, $note] = $parseRawInput(
                (string)($params['raw'] ?? ''),
                (string)($params['url'] ?? ''),
                (string)($params['note'] ?? '')
            );
            if ($url === '' && $note === '') {
                return ['ok' => false, 'msg' => '请至少填写链接或文字描述'];
            }

            $now = date('Y-m-d H:i:s');
            $item = [
                'id' => 'task_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)),
                'url' => $url,
                'note' => $note,
                'source' => $detectSource($url),
                'tags' => $normalizeTags($params['tags'] ?? []),
                'priority' => $validPriority((string)($params['priority'] ?? 'normal')),
                'status' => $validStatus((string)($params['status'] ?? 'todo')),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $items = $loadAll();
            array_unshift($items, $item);
            if (!$saveAll($items)) {
                return ['ok' => false, 'msg' => '保存失败，请检查 data/ 目录写权限'];
            }
            return [
                'ok' => true,
                'msg' => '已添加到收集箱',
                'item' => $item,
                'counts' => $buildCounts($items),
            ];
        }

        case 'update': {
            $id = trim((string)($params['id'] ?? ''));
            if ($id === '') return ['ok' => false, 'msg' => '缺少任务 ID'];

            $items = $loadAll();
            $found = null;
            foreach ($items as &$it) {
                if (($it['id'] ?? '') !== $id) continue;
                if (array_key_exists('url', $params)) {
                    [$url, ] = $parseRawInput('', (string)$params['url'], '');
                    $it['url'] = $url;
                    $it['source'] = $detectSource($url);
                }
                if (array_key_exists('note', $params)) {
                    $it['note'] = trim((string)$params['note']);
                }
                if (array_key_exists('tags', $params)) {
                    $it['tags'] = $normalizeTags($params['tags']);
                }
                if (array_key_exists('priority', $params)) {
                    $it['priority'] = $validPriority((string)$params['priority']);
                }
                if (array_key_exists('status', $params)) {
                    $it['status'] = $validStatus((string)$params['status']);
                }
                if (($it['url'] ?? '') === '' && ($it['note'] ?? '') === '') {
                    return ['ok' => false, 'msg' => '链接与描述不能同时为空'];
                }
                $it['updated_at'] = date('Y-m-d H:i:s');
                $found = $it;
                break;
            }
            unset($it);

            if ($found === null) return ['ok' => false, 'msg' => '未找到该任务'];
            if (!$saveAll($items)) return ['ok' => false, 'msg' => '保存失败'];
            return [
                'ok' => true,
                'msg' => '任务已更新',
                'item' => $found,
                'counts' => $buildCounts($items),
            ];
        }

        case 'delete': {
            $id = trim((string)($params['id'] ?? ''));
            if ($id === '') return ['ok' => false, 'msg' => '缺少任务 ID'];

            $items = $loadAll();
            $before = count($items);
            $items = array_values(array_filter($items, static fn($it) => ($it['id'] ?? '') !== $id));
            if (count($items) === $before) return ['ok' => false, 'msg' => '任务不存在'];
            if (!$saveAll($items)) return ['ok' => false, 'msg' => '删除保存失败'];

            return [
                'ok' => true,
                'msg' => '已删除',
                'counts' => $buildCounts($items),
            ];
        }

        case 'export_md': {
            $items = $loadAll();
            $lines = ["# 任务与灵感收集清单\n", '导出时间：' . date('Y-m-d H:i:s') . ' · 共 ' . count($items) . " 条\n"];
            $stMap = ['todo' => '[ ]', 'doing' => '[-]', 'done' => '[x]'];
            foreach ($items as $it) {
                $box = $stMap[$it['status'] ?? 'todo'] ?? '[ ]';
                $parts = [];
                if (!empty($it['url'])) $parts[] = $it['url'];
                if (!empty($it['note'])) $parts[] = $it['note'];
                $tags = !empty($it['tags']) ? ' `' . implode('` `', $it['tags']) . '`' : '';
                $lines[] = sprintf('- %s %s%s _(%s)_', $box, implode(' — ', $parts), $tags, $it['created_at'] ?? '');
            }
            return [
                'ok' => true,
                'markdown' => implode("\n", $lines) . "\n",
                'total' => count($items),
            ];
        }

        default:
            return ['ok' => false, 'msg' => '未知操作：' . $op];
    }
};
