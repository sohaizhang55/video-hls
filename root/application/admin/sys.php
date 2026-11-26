<?php

// +----------------------------------------------------------------------
// | ThinkAdmin
// +----------------------------------------------------------------------
// | 版权所有 2014~2019 
// +----------------------------------------------------------------------

// +----------------------------------------------------------------------

// +----------------------------------------------------------------------
// | 

// +----------------------------------------------------------------------

use app\admin\service\CaptchaService;
use app\admin\service\NodeService;
use app\admin\service\OplogService;
use library\File;
use think\Console;
use think\Db;
use think\facade\Middleware;
use think\facade\Route;
use think\Request;

if (!function_exists('auth')) {
    /**
     * 节点访问权限检查
     * @param string $node 需要检查的节点
     * @return boolean
     * @throws ReflectionException
     */
    function auth($node)
    {
        return NodeService::checkAuth($node);
    }
}

if (!function_exists('sysdata')) {
    /**
     * JSON 数据读取与存储
     * @param string $name 数据名称
     * @param array|null $value 数据内容
     * @return mixed
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     */
    function sysdata($name, array $value = null)
    {
        if (is_null($value)) {
            $data = json_decode(Db::name('SystemData')->where(['name' => $name])->value('value'), true);
            return empty($data) ? [] : $data;
        } else {
            return data_save('SystemData', ['name' => $name, 'value' => json_encode($value, JSON_UNESCAPED_UNICODE)], 'name');
        }
    }
}

if (!function_exists('sysoplog')) {
    /**
     * 写入系统日志
     * @param string $action 日志行为
     * @param string $content 日志内容
     * @return boolean
     */
    function sysoplog($action, $content='')
    {
        return OplogService::write($action, $content);
    }
}

if (!function_exists('sysqueue')) {
    /**
     * 创建异步处理任务
     * @param string $title 任务名称
     * @param string $loade 执行内容
     * @param integer $later 延时执行时间
     * @param array $data 任务附加数据
     * @param integer $double 任务多开
     * @return boolean
     * @throws \think\Exception
     */
    function sysqueue($title, $loade, $later = 0, $data = [], $double = 1)
    {
        $map = [['title', 'eq', $title], ['status', 'in', [1, 2]]];
        if (empty($double) && Db::name('SystemQueue')->where($map)->count() > 0) {
            throw new \think\Exception('该任务已经创建，请耐心等待处理完成！');
        }
        $result = Db::name('SystemQueue')->insert([
            'title'  => $title, 'preload' => $loade,
            'data'   => json_encode($data, JSON_UNESCAPED_UNICODE),
            'time'   => $later > 0 ? time() + $later : time(),
            'double' => intval($double), 'create_at' => date('Y-m-d H:i:s'),
        ]);
        return $result !== false;
    }
}

if (!function_exists('local_image')) {
    /**
     * 下载远程文件到本地
     * @param string $url 远程图片地址
     * @param boolean $force 是否强制重新下载
     * @param integer $expire 强制本地存储时间
     * @return string
     */
    function local_image($url, $force = false, $expire = 0)
    {
        $result = File::down($url, $force, $expire);
        if (isset($result['url'])) {
            return $result['url'];
        } else {
            return $url;
        }
    }
}

if (!function_exists('base64_image')) {
    /**
     * base64 图片上传接口
     * @param string $content 图片base64内容
     * @param string $dirname 图片存储目录
     * @return string
     */
    function base64_image($content, $dirname = 'base64/')
    {
        try {
            if (preg_match('|^data:image/(.*?);base64,|i', $content)) {
                list($ext, $base) = explode('|||', preg_replace('|^data:image/(.*?);base64,|i', '$1|||', $content));
                $info = File::save($dirname . md5($base) . '.' . (empty($ext) ? 'tmp' : $ext), base64_decode($base));
                return $info['url'];
            } else {
                return $content;
            }
        } catch (\Exception $e) {
            return $content;
        }
    }
}



// 后台访问控制中间件：端口限制 + 可选的 IP 白名单 + 单点登录 token 校验
Middleware::add(function (Request $request, \Closure $next) {
    $m = $request->module();
    if ($m != 'admin') return $next($request);
    $c = $request->controller(true);
    $a = $request->action();
    $ip = getIp();

    // 后台只允许从指定端口访问（0 = 不限制），见 config/app.php 的 admin_port / admin_https_port
    $is_https = ($_SERVER['REQUEST_SCHEME'] ?? '') == 'https';
    $allow_port = (int)($is_https ? config('admin_https_port') : config('admin_port'));
    if ($c && $allow_port > 0 && $request->port() != $allow_port) {
        http_response_code(404);
        \think\facade\Log::error("invalid admin req ip:{$ip}, port:" . $request->port() . ", path:{$m}/{$c}/{$a}");
        die;
    }
    if ($c == "login") return $next($request);

    // IP 白名单（admin_white_ip 表），按前缀逐段匹配：1 / 1.2 / 1.2.3 / 1.2.3.4
    if (config('admin_ip_whitelist')) {
        $suc = false;
        $match = '';
        foreach (explode(".", $ip) as $seg) {
            $match = $match === '' ? $seg : $match . '.' . $seg;
            if (Db::name('admin_white_ip')->where('ip', $match)->find()) {
                $suc = true;
                break;
            }
        }
        if (!$suc) {
            http_response_code(403);
            \think\facade\Log::error("invalid admin req not white ip:" . $ip);
            return json(['code' => 0, 'msg' => "非法ip:{$ip}"]);
        }
    }

    // 同一账号只允许一处登录：session 里的 token 必须与库里最新的一致
    $user = session('admin_user');
    if ($user && isset($user['id'])) {
        $login_token = session('login_token');
        $db_token = Db::name('system_user')->where('id', $user['id'])->value("token");
        if (!$login_token || $db_token != $login_token) {
            \think\facade\Log::info("uid:{$user['id']}, session token mismatch");
            \think\facade\Session::clear();
            \think\facade\Session::destroy();
            return redirect(url('@admin/login', '', false));
        }
    }
    return $next($request);
});

// 访问权限检查中间键
Middleware::add(function (Request $request, \Closure $next) { 
    if (NodeService::forceAuth()) {
        return $next($request);
    } elseif (NodeService::islogin()) { 
        return json(['code' => 0, 'msg' => '抱歉，没有访问该操作的权限！']);
    } else {
        $bind = $request->module();
        $url = '@'.$bind.'/login'; 
        return json(['code' => 0, 'msg' => '抱歉，需要登录获取访问权限!', 'url' => url($url)]);
    }
});

// xss检查中间键
Middleware::add(function (Request $request, \Closure $next) {  
    $c = $request->controller(true); 
    $a = $request->action();  
    $ip = getIp(); 
    foreach($_GET as $key=>$param){
        if(!is_array($param))   $param = [$param];
        foreach($param as $p){
            if(preg_match("/.*\<script.*src.*\>|eval\s*\(|atob\s*\(/", trim(strtolower($p)))){
                \think\facade\Log::error("xss, admin/{$c}/{$a}, ip:{$ip}, {$key}:{$p}"); 
                return json(['code' => 0, 'msg' => "非法:{$key}"]);
            } 
        }
    } 
    foreach($_POST as $key=>$param){
        if(!is_array($param))   $param = [$param];
        foreach($param as $p){
            if(preg_match("/.*\<script.*src.*\>|eval\s*\(|atob\s*\(/", trim(strtolower($p)))){
                \think\facade\Log::error("xss, admin/{$c}/{$a}, ip:{$ip}, {$key}:{$p}"); 
                return json(['code' => 0, 'msg' => "非法:{$key}"]);
            } 
        }
    } 
    return $next($request);
});

// 注册系统服务指令
Console::addDefaultCommands([
    'app\admin\queue\task\Stop',
    'app\admin\queue\task\Work',
    'app\admin\queue\task\Start',
    'app\admin\queue\task\State',
    'app\admin\queue\task\Query',
    'app\admin\queue\task\Listen',
]);

// ThinkAdmin 图形验证码
Route::get('/think/admin/captcha', function () {
    $image = new CaptchaService();
    return json(['code' => '1', 'info' => '生成验证码', 'data' => [
        'uniqid' => $image->getUniqid(), 'image' => $image->getData()
    ]]);
});
