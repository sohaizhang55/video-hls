<?php

// +----------------------------------------------------------------------
// | ThinkAdmin
// +----------------------------------------------------------------------
// | 版权所有 2014~2019 广州楚才信息科技有限公司 [ http://www.cuci.cc ]
// +----------------------------------------------------------------------
// | 官方网站: http://demo.thinkadmin.top
// +----------------------------------------------------------------------
// | 开源协议 ( https://mit-license.org )
// +----------------------------------------------------------------------
// | gitee 代码仓库：https://gitee.com/zoujingli/ThinkAdmin
// | github 代码仓库：https://github.com/zoujingli/ThinkAdmin
// +----------------------------------------------------------------------

/* 定义会话路径 */
$_path_ = env('runtime_path') . 'sess' . DIRECTORY_SEPARATOR;
file_exists($_path_) || mkdir($_path_, 0755, true);
$_name_ = 's' . substr(md5(__DIR__), -8);

$project = basename(dirname(dirname(dirname(__FILE__)))); 

/* 配置会话参数 */
return [
    'prefix' => 'fw',
    'path'   => $_path_,
    'name'   => $_name_,
    'expire'   => 86400,  //1day
    'use_cookies'   =>1,
    'auto_start'    => 1,
    'type' => 'redis',
    // 连接信息复用 config/app.php 的 redis 配置，和 redis_client() 保持一致。
    // 能读到是因为 ThinkPHP 按文件名顺序加载配置，app.php 在 session.php 之前
    'host'         => config('app.redis.host'),
    'port'         => config('app.redis.port'),
    'password'     => config('app.redis.password'),
    'select'       => 1, // 操作库
    'session_name' => $project . '_sess_', // sessionkey前缀

];
