<?php

return [ 
    'version' => '20100106',  //版本号
    // 应用调试模式
    'app_debug'                 => false,
    // 应用Trace调试
    'app_trace'                 => false,
    // 0按名称成对解析 1按顺序解析
    'url_param_type'            => 1,
    // 当前 ThinkAdmin 版本号
    'thinkadmin_ver'            => 'v5',

    'default_timezone'       => 'America/New_York',

    'default_lang'       => 'zh-cn',
    // 是否开启多语言
    'lang_switch_on'         => true,

    'empty_controller'          => 'Error',

    'pwd_str'                   => 'change-me-to-a-random-string',  //盐

    'pwd_error_num'             => 10,    //密码连续错误次数

    'allow_login_min'           => 5,     //密码连续错误达到次数后的冷却时间，分钟

    'default_filter'            => 'trim', 
    
    'redis' => [
        'host'       => '127.0.0.1',
        'port'       => 6379,
        'password'   => '',
        'select'     => 0,
        'timeout'    => 0,
        'expire'     => 0,
        'persistent' => true, 
        'serialize'  => true,
    ], 
 
    'verify'    => false,            //是否验证手机验证码
    // 后台只允许从这两个端口访问，0 = 不限制（与 deploy/nginx.*.sample 的 listen 保持一致）
    'admin_port'         => 8080,
    'admin_https_port'   => 8443,
    // 打开后，后台所有请求都必须来自 admin_white_ip 表里的 IP（按前缀匹配，如 1.2.3 匹配 1.2.3.x）
    'admin_ip_whitelist' => false,
];
