<?php
// 容器专用：以 app.sample.php 为基础，只覆盖跟环境有关的项
$config = require __DIR__ . '/app.sample.php';

$config['redis']['host'] = getenv('REDIS_HOST') ?: 'redis';

return $config;
