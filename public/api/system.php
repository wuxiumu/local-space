<?php
// 系统运行状态 API（JSON）：/api/system.php → 本机硬件/CPU/内存/磁盘/电量/网络/服务状态
require dirname(__DIR__, 2) . '/backend/bootstrap.php';
enforce_auth();
json_out(sys_collect_status(!empty($_GET['force'])));
