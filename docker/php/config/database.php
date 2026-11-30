<?php
// 容器专用：连接信息从环境变量读取（在 docker-compose.yml 里设置）
$config = require __DIR__ . '/database.sample.php';

$config['hostname'] = getenv('DB_HOST');
$config['database'] = getenv('DB_NAME');
$config['username'] = getenv('DB_USER');
$config['password'] = getenv('DB_PASSWORD');
$config['hostport'] = getenv('DB_PORT') ?: '3306';

return $config;
