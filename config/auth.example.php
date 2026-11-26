<?php
/**
 * HTTP Basic 认证配置示例。
 * 启用方式：
 *   cp config/auth.example.php config/auth.php
 *   把 enabled 改为 true，并生成密码哈希：
 *   php -r "echo password_hash('你的密码', PASSWORD_DEFAULT);"
 * 注意：config/auth.php 已加入 .gitignore，不会提交到仓库。
 */
return [
    'enabled' => false,
    'user' => 'admin',
    // password_hash('你的密码', PASSWORD_DEFAULT) 的结果
    'password_hash' => '',
];
