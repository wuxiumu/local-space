<?php
// system-monitor 插件后端接口（经 /api/plugin.php?action=call&id=system-monitor&op=status 调用）
return static function (string $op, array $params, array $plugin): array {
    return sys_collect_status(!empty($params['force']));
};
