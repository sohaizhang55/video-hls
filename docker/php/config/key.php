<?php
// 容器专用：密钥从环境变量读取，生成后不要再改（改了已加密的数据就解不开）
return [
    'new_key' => getenv('APP_KEY'),
];
