<?php

use think\Db;

function array_val($dict, $key, $default=''){
    if(isset($dict[$key]))    return $dict[$key];
    return $default;
}

function redis_client(){
    $redis_conf = config("app.redis");
    $redis = new \Redis;
    if ($redis_conf['persistent']) {
        $redis->pconnect($redis_conf['host'], $redis_conf['port'], $redis_conf['timeout'], 'persistent_id_' . $redis_conf['select']);
    } else {
        $redis->connect($redis_conf['host'], $redis_conf['port'], $redis_conf['timeout']);
    }

    if ('' != $redis_conf['password']) {
        $redis->auth($redis_conf['password']);
    }

    if (0 != $redis_conf['select']) {
        $redis->select($redis_conf['select']);
    }
    return $redis;
}

header("Content-type:text/html;charset=utf-8");

function getIp()
{ 
    if (isset ($_SERVER['REMOTE_ADDR']) && $_SERVER['REMOTE_ADDR'])    
        return $_SERVER['REMOTE_ADDR'];
    if (isset ($_SERVER['HTTP_X_FORWARDED_FOR']) && $_SERVER['HTTP_X_FORWARDED_FOR'])    
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    if (isset ($_SERVER['HTTP_CLIENT_IP']) && $_SERVER['HTTP_CLIENT_IP'])    
        return $_SERVER['HTTP_CLIENT_IP'];
    return "unknown";
}

function getTrueIp() {
    $forwardedFor = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? false;

    if ($forwardedFor) {
        $ipAddresses = explode(',', $forwardedFor);
        $clientIp = trim($ipAddresses[0]); // 获取客户端的原始 IP 地址，即 192.168.0.1
    } else {
        $clientIp = getIp(); // 使用默认方法获取 IP 地址
    }

    return $clientIp;

}

function my_decode($data){
    return json_decode($data , JSON_UNESCAPED_UNICODE);
}

function tag_encode(array $data)
{

    if (!is_array($data)) return $data;

    foreach ($data as &$row) {
        $row = "[" . $row . "]";
    }

    $data = implode(",", $data);

    return $data;
}

function tag_decode(string $data)
{

    if (!$data) return [];

    $data = explode(",", $data);

    foreach ($data as &$row) {
        $row = str_replace(["[", "]"], "", $row);
    }

    return $data;
}

/**
 * rc4加密算法,解密方法直接再一次加密就是解密
 * @param  [type] $data 要加密的数据
 * @param  [type] $pwd  加密使用的key
 * @return [type]       [description]
 */
function rc4($data, $pwd) {
    $key[]       = "";
    $box[]       = "";
    $pwd_length  = strlen($pwd);
    $data_length = strlen($data);
    $cipher      = '';
    for ($i = 0; $i < 256; $i++) {
        $key[$i] = ord($pwd[$i % $pwd_length]);
        $box[$i] = $i;
    }
    for ($j = $i = 0; $i < 256; $i++) {
        $j       = ($j + $box[$i] + $key[$i]) % 256;
        $tmp     = $box[$i];
        $box[$i] = $box[$j];
        $box[$j] = $tmp;
    }
    for ($a = $j = $i = 0; $i < $data_length; $i++) {
        $a       = ($a + 1) % 256;
        $j       = ($j + $box[$a]) % 256;
        $tmp     = $box[$a];
        $box[$a] = $box[$j];
        $box[$j] = $tmp;
        $k = $box[(($box[$a] + $box[$j]) % 256)];
        $cipher .= chr(ord($data[$i]) ^ $k);
    }
    return $cipher;
}

function is_encrypt_key($val){
    $prefix = substr($val, 0, 32);
    $enstr = substr($val, 32); 
    if($prefix != md5($enstr))  return false;
    return true;
}

//config('key.new_key') 有可能会丢失，只用于能在其他地方找回数据的加密
function encrypt_key($val, $msgkey=null){ 
    if(!$msgkey)   $msgkey = md5(config('key.new_key'));
    $enstr  = base64_encode(rc4($val, $msgkey)); 
    $prefix = md5($enstr);
    $savestr = $prefix . $enstr;
    return $savestr;
}

//config('key.new_key') 有可能会丢失，只用于能在其他地方找回数据的加密
function decrypt_key($val, $msgkey=null){ 
    if(!$msgkey)   $msgkey = md5(config('key.new_key'));
    $prefix = substr($val, 0, 32);
    $enstr = substr($val, 32);  
    return rc4(base64_decode($enstr), $msgkey); 

}

function sysconf($name, $value = null)
{ 
    $data = [];
    list($field, $raw) = explode('|', "{$name}|"); 
    if ($value !== null) { 
        list($row, $data) = [['name' => $field, 'value' => $value], []];
        return \library\tools\Data::save('SystemConfig', $row, 'name');
    } 
    $val = Db::name('SystemConfig')->where('name', $field)->value('value');
    if($val === null)   return '';
    if (strtolower($raw) === 'raw') {
        return $val;
    } else {
        return ($val);
    } 
}

/**
 * 请确保安装 openssl 
 */
function gen_openssl() {

    $key = openssl_random_pseudo_bytes(16); // 128-bit key for AES-128 encryption
    $iv = openssl_random_pseudo_bytes(16); // 16-byte IV

    file_put_contents('enc.key', $key);
    file_put_contents('enc.keyinfo', "#EXTM3U\nenc.key\n" . bin2hex($iv));

}

/**
 * 把一个值转义成单个 shell 参数
 *
 * Linux 用 escapeshellarg（单引号包裹，里面任何字符都不会被 shell 解释）。
 * Windows 的 escapeshellarg 会把 % 换成空格，ffmpeg 的分片模板 xxx_%03d.ts 会被改坏，
 * 所以改用双引号包裹并去掉值里的双引号（双引号内 cmd 的 & | < > 都按字面处理）。
 */
function shell_arg(string $value): string {
    if (DIRECTORY_SEPARATOR === '\\') {
        return '"' . str_replace('"', '', $value) . '"';
    }
    return escapeshellarg($value);
}

/**
 * 用 ffmpeg 把视频切成 HLS（m3u8 + ts 分片）
 *
 * 产物：$outputFile（如 .../abc.m3u8）与同目录的 abc_000.ts、abc_001.ts ……，每片约 10 秒。
 * 所有路径都经 escapeshellarg 转义后再拼进命令，文件名里带空格、引号、分号也不会被 shell 解释。
 *
 * 请确保系统安装 ffmpeg；加密（AES-128）需要 openssl
 *
 * @param string $inputFile  输入视频，本地路径或 http(s) 地址
 * @param string $outputFile 输出的 m3u8 完整路径
 * @param bool   $encode     是否加密分片
 * @return int 0 = 成功
 * @throws Exception ffmpeg 返回非 0
 */
function convert_mp42hls($inputFile , $outputFile , $encode = false) {

    $outputDir = dirname($outputFile);
    $basename = pathinfo($outputFile, PATHINFO_FILENAME);
    $segmentPattern = $outputDir . DIRECTORY_SEPARATOR . $basename . '_%03d.ts';

    $encode_string = "";
    if($encode == true) {

        if(!file_exists("enc.key") || !file_exists("enc.keyinfo")) {
            gen_openssl();
        }

        $encode_string = "-hls_key_info_file " . escapeshellarg('enc.keyinfo');
    }

    // 执行 FFmpeg 命令将 MP4 转换为 HLS
    $cmd = sprintf(
        'ffmpeg -y -i %s -c:a aac -strict -2 -c:v libx264 -hls_time 10 %s -hls_list_size 0 -hls_segment_filename %s %s 2>&1',
        shell_arg($inputFile),
        $encode_string,
        shell_arg($segmentPattern),
        shell_arg($outputFile)
    );

    \think\facade\Log::info("convert_mp42hls cmd :" . $cmd);
    exec($cmd, $output, $return);

    if($return !== 0) {
        // ffmpeg 的错误信息在输出的最后几行
        $tail = implode("\n", array_slice($output, -5));
        \think\facade\Log::error("convert_mp42hls err code:{$return}, " . $tail);
        throw new Exception("convert_mp42hls err code:{$return}, " . $tail);
    }

    return $return;
}

function doCaptureFirstFrameFromM3U8($m3u8url) {

    $App = new \think\App();
    $new_files = $App->getRootPath();

    $root_path = __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR;

    $outputImgPath = $root_path . "public" . DIRECTORY_SEPARATOR .  'first_frame'. DIRECTORY_SEPARATOR ;
  
    $outputImgPath = $outputImgPath . basename($m3u8url , ".m3u8") . "-" . "1" . ".jpg"; //文件名称
    // 确保目录存在
    if (!is_dir(dirname($outputImgPath))) {
        mkdir(dirname($outputImgPath), 0777, true);
    }   

    return (captureFirstFrameFromM3U8($m3u8url , $outputImgPath));
}

/**
 * 从 m3u8 视频中截取第一帧图像
 *
 * @param string $m3u8Url m3u8 视频地址
 * @param string $outputImagePath 输出图片完整路径（.jpg）
 * @return array ['success' => bool, 'message' => string]
 */
function captureFirstFrameFromM3U8(string $m3u8Url, string $outputImagePath): array
{
    // 确保路径是安全的
    $escapedUrl = escapeshellarg($m3u8Url);
    $escapedOutput = escapeshellarg($outputImagePath);

    // 构建 ffmpeg 命令
    $command = sprintf(
        'ffmpeg -y -analyzeduration 10000000 -probesize 5000000 -i %s -frames:v 1 -q:v 2 %s 2>&1',
        $escapedUrl,
        $escapedOutput
    );

    // 执行命令
    exec($command, $output, $returnVar);

    // 判断结果
    if ($returnVar === 0 && file_exists($outputImagePath)) {

        $realPath = str_replace('\\', '/', realpath($outputImagePath));
        // 找到 public 的位置
        $pos = strpos($realPath, '/public/');
        $relativePath = "/" . substr($realPath, $pos + strlen('/public/'));
        
        $storage_type = sysconf("storage_type");

        if($storage_type != "local") {
            \library\File::instance($storage_type)->save($relativePath, file_get_contents($realPath), true);
        }
       

        return [
            'success' => true,
            'message' => $relativePath
        ];
    } else {
        return [
            'success' => false,
            'message' => implode("\n", $output)
        ];
    }
}

function get_filesystem_domain() {
    $dns = "";

    $dns_name = "storage_".sysconf("storage_type")."_domain";

    $dns = sysconf($dns_name) ?? "";

    if($dns) $dns = "https://" . $dns;

    return $dns;
}

/**
 * 给日志加上调用位置前缀，如 [command/TaskM3u8(87)] xxx
 * 由 thinkphp/library/think/Log.php（本项目改过）的 info/error 等方法调用，不能删
 */
function trace_log($trace, $message){
    if(!isset($trace['file']) || !isset($trace['line']))  return $message;
    $file = str_replace('.php', '', $trace['file']);
    $line = $trace['line'];
    $ds = DIRECTORY_SEPARATOR;
    $file = implode($ds, array_reverse(array_slice(array_reverse(explode($ds, $file)), 0, 3)));
    $message = "[{$file}($line)] {$message}";
    return $message;
}

/**
 * 模板过滤器 |format_datetime 用，覆盖 think-library 的同名函数（那边是「Y年m月d日」格式）
 */
function format_datetime($datetime, $format = 'Y-m-d H:i:s')
{
    if (empty($datetime)) return '-';
    if (is_numeric($datetime)) {
        return date($format, $datetime);
    } else {
        return date($format, strtotime($datetime));
    }
}
