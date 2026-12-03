<?php
// site-catalog 插件后端接口（经 /api/plugin.php?action=call&id=site-catalog&op=list 调用）
return static function (string $op, array $params, array $plugin): array {
    return proto_catalog_query($params);
};
