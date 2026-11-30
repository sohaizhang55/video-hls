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

    // 执行 FFmpeg 命令将 MP4 转换为 HLS
    $cmd = sprintf(
        'ffmpeg -y -i %s -c:a aac -strict -2 -c:v libx264 -hls_time 10 %s -hls_list_size 0 -hls_segment_filename %s %s 2>&1',
        shell_arg($inputFile),
        hls_key_info_arg($encode),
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

/**
 * 多码率版本：一次转出多个清晰度，外加一个主播放列表，播放器按网速自动切换
 *
 * 产物都在 $outputFile 同目录，沿用 abc_ 前缀，上传、清理时不用区分单 / 多码率：
 *   abc.m3u8           主播放列表（地址回写到剧集，和单码率时一样）
 *   abc_720p.m3u8      各清晰度的播放列表
 *   abc_720p_000.ts    各清晰度的分片
 *
 * 按短边缩放，竖屏、横屏都适用；不放大，原片 720p 时 1080 这一档会被跳过。
 * 各档在同一时间点强制插关键帧，分片边界对齐，播放器切换清晰度时不会卡顿。
 *
 * @param string $inputFile  输入视频，本地路径或 http(s) 地址
 * @param string $outputFile 输出的主播放列表完整路径
 * @param int[]  $shorts     要输出的档位（短边像素），由 parse_abr_levels() 得到
 * @param bool   $encode     是否加密分片
 * @return int 0 = 成功
 * @throws Exception ffprobe / ffmpeg 失败
 */
function convert_mp42hls_abr($inputFile, $outputFile, array $shorts, $encode = false) {

    $outputDir = dirname($outputFile);
    $basename = pathinfo($outputFile, PATHINFO_FILENAME);

    $probe = probe_video($inputFile);
    $short = min($probe['width'], $probe['height']);
    $landscape = $probe['width'] >= $probe['height'];
    $hasAudio = $probe['has_audio'];

    $bitrates = hls_abr_bitrates();
    rsort($shorts);   // 从高到低，主播放列表里高清排前面
    $levels = [];
    foreach ($shorts as $s) {
        if ($s <= $short) {
            $levels[] = ['name' => "{$s}p", 'short' => $s, 'bitrate' => $bitrates[$s]];
        }
    }
    if (!$levels) {
        // 配置的档位都比原片高：只出一档，保持原尺寸（宽高要是偶数），
        // 码率取不高于原片的最近一档（原片 720p 就用 720 的码率），比所有档都小就用最低档
        $s = $short - $short % 2;
        $bitrate = reset($bitrates);
        foreach ($bitrates as $levelShort => $b) {
            if ($levelShort <= $s) {
                $bitrate = $b;
            }
        }
        $levels = [['name' => "{$s}p", 'short' => $s, 'bitrate' => $bitrate]];
    }

    // 拼出每一档的缩放、输出流、码率、命名
    $splitOut = '';
    $scales = [];
    $maps = [];
    $rates = [];
    $streamMap = [];
    foreach ($levels as $i => $l) {
        $splitOut .= "[s{$i}]";
        // 横屏固定高度、竖屏固定宽度，另一边按比例算（-2 = 保持比例并取偶数）
        $size = $landscape ? "-2:{$l['short']}" : "{$l['short']}:-2";
        $scales[] = "[s{$i}]scale={$size}[v{$i}]";
        // 每一档都带上第一条音轨；没有音轨的视频不能 map，否则 ffmpeg 报错
        $maps[] = '-map ' . shell_arg("[v{$i}]") . ($hasAudio ? ' -map 0:a:0' : '');
        $b = $l['bitrate'];
        $rates[] = sprintf('-b:v:%1$d %2$dk -maxrate:v:%1$d %3$dk -bufsize:v:%1$d %4$dk', $i, $b, (int)($b * 1.1), $b * 2);
        $streamMap[] = "v:{$i}" . ($hasAudio ? ",a:{$i}" : '') . ",name:{$l['name']}";
    }
    $filterComplex = '[0:v]split=' . count($levels) . $splitOut . ';' . implode(';', $scales);

    $cmd = sprintf(
        'ffmpeg -y -i %s -filter_complex %s %s -c:v libx264 -pix_fmt yuv420p %s %s'
        . ' -force_key_frames %s -f hls -hls_time 10 -hls_list_size 0 %s'
        . ' -master_pl_name %s -var_stream_map %s -hls_segment_filename %s %s 2>&1',
        shell_arg($inputFile),
        shell_arg($filterComplex),
        implode(' ', $maps),
        implode(' ', $rates),
        $hasAudio ? '-c:a aac -strict -2 -b:a 128k' : '',
        shell_arg('expr:gte(t,n_forced*10)'),   // 每 10 秒强制一个关键帧，和 hls_time 一致
        hls_key_info_arg($encode),
        shell_arg($basename . '.m3u8'),         // 主播放列表，和各档播放列表放在同一目录
        shell_arg(implode(' ', $streamMap)),
        shell_arg($outputDir . DIRECTORY_SEPARATOR . $basename . '_%v_%03d.ts'),
        shell_arg($outputDir . DIRECTORY_SEPARATOR . $basename . '_%v.m3u8')
    );

    \think\facade\Log::info("convert_mp42hls_abr cmd :" . $cmd);
    exec($cmd, $output, $return);

    if ($return !== 0) {
        $tail = implode("\n", array_slice($output, -5));
        \think\facade\Log::error("convert_mp42hls_abr err code:{$return}, " . $tail);
        throw new Exception("convert_mp42hls_abr err code:{$return}, " . $tail);
    }

    return $return;
}

/**
 * 支持的多码率档位：短边像素 => 视频码率（kbps），竖屏、横屏通用
 */
function hls_abr_bitrates(): array {
    return [
        360  => 800,
        480  => 1200,
        540  => 2000,
        720  => 2800,
        1080 => 5000,
        1440 => 8000,
        2160 => 14000,
    ];
}

/**
 * 解析多码率档位配置，如 "480,720,1080"
 *
 * 中英文逗号、空格都能分隔，去重后从小到大排序；空字符串表示单码率，返回空数组。
 *
 * @return int[] 档位（短边像素），从小到大
 * @throws Exception 有不支持的档位
 */
function parse_abr_levels($value): array {
    $parts = preg_split('/[\s,，]+/u', trim((string)$value), -1, PREG_SPLIT_NO_EMPTY);
    if ($parts === false) {
        // 不是合法的 UTF-8（比如 GBK 编码的中文逗号），/u 模式会直接失败
        throw new Exception("码率档位格式不正确，请用逗号分隔数字，如 480,720,1080");
    }
    $supported = hls_abr_bitrates();
    $levels = [];
    foreach ($parts as $p) {
        if (!ctype_digit($p) || !isset($supported[(int)$p])) {
            throw new Exception("不支持的码率档位「{$p}」，可选：" . implode(',', array_keys($supported)));
        }
        $levels[] = (int)$p;
    }
    $levels = array_values(array_unique($levels));
    sort($levels);
    return $levels;
}

/**
 * 用 ffprobe 读取视频的显示尺寸、是否有音轨
 *
 * 手机拍的视频常带旋转信息（编码是 1920x1080，显示为竖屏），ffmpeg 解码时会自动转正，
 * 所以这里也返回转正后的尺寸，后面按这个尺寸判断横竖屏。
 *
 * @return array ['width' => int, 'height' => int, 'has_audio' => bool]
 * @throws Exception ffprobe 失败或没有视频流
 */
function probe_video(string $inputFile): array {

    $cmd = sprintf('ffprobe -v error -show_streams -of json %s 2>&1', shell_arg($inputFile));
    exec($cmd, $output, $return);

    $info = json_decode(implode("\n", $output), true);
    if ($return !== 0 || !isset($info['streams'])) {
        throw new Exception("ffprobe err code:{$return}, " . implode("\n", array_slice($output, -5)));
    }

    $video = null;
    $hasAudio = false;
    foreach ($info['streams'] as $s) {
        // attached_pic 是嵌在文件里的封面图，也算视频流，要跳过
        if ($s['codec_type'] === 'video' && !$video && empty($s['disposition']['attached_pic'])) {
            $video = $s;
        }
        if ($s['codec_type'] === 'audio') {
            $hasAudio = true;
        }
    }
    if (!$video) {
        throw new Exception("ffprobe: no video stream in {$inputFile}");
    }

    // 旋转信息：旧版本写在 tags.rotate，新版本写在 side_data_list[].rotation
    $rotation = (int)($video['tags']['rotate'] ?? 0);
    foreach ($video['side_data_list'] ?? [] as $sd) {
        if (isset($sd['rotation'])) {
            $rotation = (int)$sd['rotation'];
        }
    }

    $width = (int)$video['width'];
    $height = (int)$video['height'];
    if (abs($rotation) % 180 === 90) {
        list($width, $height) = [$height, $width];
    }

    return ['width' => $width, 'height' => $height, 'has_audio' => $hasAudio];
}

/**
 * HLS 加密（AES-128）的 ffmpeg 参数，不加密时返回空字符串
 */
function hls_key_info_arg($encode): string {
    if ($encode != true) {
        return '';
    }
    if (!file_exists("enc.key") || !file_exists("enc.keyinfo")) {
        gen_openssl();
    }
    return "-hls_key_info_file " . escapeshellarg('enc.keyinfo');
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
