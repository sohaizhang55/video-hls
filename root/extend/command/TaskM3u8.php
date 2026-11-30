<?php

namespace command;

use Exception;
use think\console\Input;
use think\console\Output;
use think\Db;
use think\facade\App;

class TaskM3u8 extends BaseCmd
{
    protected function configure()
    {
        $this->setName('TaskM3u8')
            ->setDescription('影片解码定时器任务');
    }

    protected function do_execute(Input $input, Output $output)
    {

        $this->convert_mp4(); // 转码 - 根据模式处理
        $this->upload(); // 上传 - 本地转码处理后，上传
        $this->aliyun_check_job(); // 阿里云转码任务检查 
        $this->update(); // 更新 - 统一处理
        $this->delete_ori_path(); //完成后删除本地原始文件 - 释放空间
        $output->writeln('success');
    }


    function convert_mp4()
    {
        $row = Db::name('task_m3u8')
            ->where('status', "eq", 1)
            ->order("addtime asc")
            ->find();

        if (!$row) {
            \think\facade\Log::info("convert_mp4 no record found");
            return;
        }

        $inputFile = $row["ori_path"];


        Db::name('task_m3u8')
            ->where('id', "eq", $row["id"])
            ->update([
                "status" => 2,
            ]);

        $mode = $row["mode"];

        Db::startTrans();
        try {

            $cost_start_time = time();

            $update = [];
            if ($mode == 1) {
                $ret = $this->local_convert($inputFile, $row["abr_levels"]);

                $update = [
                    "status" => 3,
                    "cost_time" => time() - $cost_start_time,
                    "temp_path" => $ret["temp_path"],
                ];

            } else {
                $ret = $this->aliyun_convert($inputFile);

                $update = [
                    "status" => 7,
                    "job_id" => $ret["job_id"]
                ];

            }    
            
            Db::name('task_m3u8')
                ->where('id', "eq", $row["id"])
                ->update($update);

            Db::commit();
        } catch (\Exception $e) {

            Db::rollback();
            Db::name('task_m3u8')->where('id', "eq", $row["id"])->update([
                "status" => -1,
                "remark" => $e->getMessage(),
            ]);

            \think\facade\Log::error("convert_mp4 from id:{$row['id']}, err:" . $e->getMessage());
        }
    }

    /**
     * 本机解码
     *
     * @param string $inputFile 原始视频
     * @param string $abrLevels 多码率档位，如 "480,720,1080"，空 = 单码率（任务的 abr_levels 字段，建任务时定下来）
     */
    private function local_convert($inputFile, $abrLevels = '')
    {

        // 非完整url - 为本地
        // /upload/82d9b86b01560ce1/7d310f3fd2a79ca9.mp4
        // https://<bucket>.<endpoint>/m3u8/demo/7d310f3fd2a79ca9.mp4
        if (!filter_var($inputFile, FILTER_VALIDATE_URL)) {
            $inputFile =  App::getRootPath() . "public" . $inputFile;
        }

        $dirname = basename(dirname($inputFile));
        $fileInfo = pathinfo($inputFile);
        $basename = $fileInfo['filename'];
        $temp_path = "/upload/temp/m3u8/{$dirname}/";
        $temp_folder = App::getRootPath() . "public" . $temp_path;
        $temp_filename = "{$basename}.m3u8";

        if (!file_exists($temp_folder)) {
            //检查是否有该文件夹，如果没有就创建，并给予最高权限
            //服务器给文件夹权限
            mkdir($temp_folder, 0777, true);
        }

        $temp_folder .= $temp_filename;

        $levels = parse_abr_levels($abrLevels);
        $return = $levels
            ? convert_mp42hls_abr($inputFile, $temp_folder, $levels)
            : convert_mp42hls($inputFile, $temp_folder);

        if (!($return === 0)) {
            throw new Exception('转换失败，请检查输入文件和输出文件夹路径，以及 FFmpeg 是否正确安装。');
        }

        $ret["temp_path"] = $temp_path . $temp_filename;

        return $ret;
    }


    private function aliyun_convert($inputFile)
    {

        if (!filter_var($inputFile, FILTER_VALIDATE_URL)) {
            $inputFile =  App::getRootPath() . "public" . $inputFile;
        }

        // 设置区域ID
        $regionId = sysconf("aliyun_mts_region_id"); // 例如：华东2（上海）
        // 设置AccessKey ID和AccessKey Secret
        $accessKeyId = sysconf("aliyun_mts_access_key_id");
        $accessKeySecret = sysconf("aliyun_mts_access_key_secret");
        $endpoint = sysconf("aliyun_mts_endpoint"); // 例如 'oss-cn-shanghai.aliyuncs.com'
        $bucket = sysconf("aliyun_mts_bucket");
        $templateGroupId = sysconf("aliyun_mts_template_group_id");
        $pipelineId = sysconf("aliyun_mts_pipeline_id");
        $object = basename($inputFile);
        $dirname = basename(dirname($inputFile));

        $ossClient = new \OSS\OssClient($accessKeyId, $accessKeySecret, $endpoint);
        $ossClient->uploadFile($bucket, "m3u8/{$dirname}/".$object , $inputFile);

        // 初始化客户端
        \AlibabaCloud\Client\AlibabaCloud::accessKeyClient($accessKeyId, $accessKeySecret)
            ->regionId($regionId)
            ->asDefaultClient();


        $filePath = $inputFile;
        $dirname = basename(dirname($filePath));
        $fileInfo = pathinfo($filePath);
        $basename = $fileInfo['filename'];
        // $extension = $fileInfo['extension'];
        $path = "m3u8/{$dirname}/";
        $file_name = "{$basename}";

        $request = \AlibabaCloud\Mts\Mts::v20140618()->submitJobs();
        $result = $request
            ->withInput(json_encode([
                "Location" => 'oss-' . $regionId,
                'Bucket' => $bucket,
                'Object' => "m3u8/{$dirname}/".$object
            ]))
            ->withOutputs(json_encode([[
                'OutputObject' => $path . $file_name,
                'Container' => ['Format' => 'm3u8'],
                'Video' => [
                    'Codec' => 'H.264',
                    'Bitrate' => '1000',
                    'Width' => '1280',
                    'Height' => '720',
                    'Fps' => '25'
                ],
                'Audio' => [
                    'Codec' => 'AAC',
                    'Bitrate' => '128',
                    'Channels' => '2',
                    'Samplerate' => '44100'
                ],
                'TemplateId' => $templateGroupId,
                'Segment' => [
                    'Duration' => '10'
                ]
            ]]))
            ->withOutputBucket($bucket)
            ->withOutputLocation('oss-' . $regionId)
            ->withPipelineId($pipelineId)
            ->request();

        $jobId = $result['JobResultList']['JobResult'][0]['Job']['JobId'];

        $ret["job_id"] = $jobId;

        return $ret;
    }

    private function aliyun_check_job()
    {

        $rows = Db::name('task_m3u8')
            ->where('status', "eq", 7)
            ->where('mode', "eq", 2)
            ->order("addtime asc")
            ->select();

        if (!$rows) {
            \think\facade\Log::info("update no record found");
            return;
        }

        // 设置区域ID
        $regionId = sysconf("aliyun_mts_region_id"); // 例如：华东2（上海）
        // 设置AccessKey ID和AccessKey Secret
        $accessKeyId = sysconf("aliyun_mts_access_key_id");
        $accessKeySecret = sysconf("aliyun_mts_access_key_secret");

        //自定义域名
        $custom_cdn_domain = sysconf("aliyun_mts_custom_cdn_domain");

        // 初始化客户端
        \AlibabaCloud\Client\AlibabaCloud::accessKeyClient($accessKeyId, $accessKeySecret)
            ->regionId($regionId)
            ->asDefaultClient();


        foreach ($rows as $row) {

            $jobId = $row["job_id"];

            Db::startTrans();

            try {             
            
                // 查询作业状态
                // 文档 https://next.api.aliyun.com/api/Mts/2014-06-18/QueryJobList?tab=DOC&lang=PHP&params={}
                $response = \AlibabaCloud\Mts\Mts::v20140618()->queryJobList()
                    ->withJobIds($jobId)
                    ->request();
            
                // 获取作业详细信息
                $jobList = $response['JobList'];
                if (!empty($jobList)) {
                    $job = $jobList['Job'][0];
                    $jobStatus = $job['State'];

                    
                    \think\facade\Log::info("aliyun_check_job from job_id:{$jobId}" . var_export([
                        "JobId" => $jobId,
                        "percent" => $job["Percent"],
                        "FinishTime" => $job["FinishTime"] ?? 0,
                        "State" => $jobStatus,
                        "CreationTime" => $job['CreationTime'] ?? 0,
                        "SubmitTime" => $job['SubmitTime'] ?? 0,
                        "Code" => $job['Code'] ?? "",
                        "Message" => $job['Message'] ?? "",
                    ] , true));

                    // Submitted：作业已提交。
                    // Transcoding：转码中。
                    // TranscodeSuccess：转码成功。
                    // TranscodeFail：转码失败。
                    // TranscodeCancelled

                    if($jobStatus == "TranscodeSuccess") {

                        $finishTime = strtotime($job['FinishTime']);
                        $submitTime = strtotime($job['SubmitTime']);
                        $creationTime = strtotime($job['CreationTime']);

                        // 计算时间差（以秒为单位）
                        $duration = bcsub($finishTime , $submitTime , 0);

                        $bucket = $job['Output']["OutputFile"]["Bucket"];
                        $object = $job['Output']["OutputFile"]["Object"];
                        $location = $job['Output']["OutputFile"]["Location"];

                        
                        if($custom_cdn_domain) {
                            $url = "{$custom_cdn_domain}/{$object}";
                        }else{
                            $url = "https://{$bucket}.{$location}.aliyuncs.com/{$object}";
                        }
                      

                        Db::name('task_m3u8')->where('id', "eq", $row["id"])->update([
                            "status" => 5,
                            "path" => $url,
                            "cost_time" => $duration,
                        ]);

                    }elseif($jobStatus == "TranscodeFail" || $jobStatus == "TranscodeCancelled") {

                        Db::name('task_m3u8')->where('id', "eq", $row["id"])->update([
                            "status" => -1,
                            "remark" => $jobStatus . " : " . $jobId,
                        ]);

                    }
                } else {
                    Db::name('task_m3u8')->where('id', "eq", $row["id"])->update([
                        "status" => -1,
                        "remark" => "No job found with Job ID: " . $jobId,
                    ]);
                }
                Db::commit();
            } catch (\Exception $e) {

                Db::rollback();
                Db::name('task_m3u8')->where('id', "eq", $row["id"])->update([
                    "status" => -1,
                    "remark" => $e->getMessage(),
                ]);

                \think\facade\Log::error("aliyun_check_job from id:{$row['id']}, err:" . $e->getMessage());
            }

        }

        return;
    }

    public function upload()
    {

        $row = Db::name('task_m3u8')
            ->where('status', "eq", 3)
            ->where('mode', "eq", 1)
            ->order("addtime asc")
            ->find();

        if (!$row) {
            \think\facade\Log::info("upload no record found");
            return;
        }

        $file = $row["temp_path"];
        if (!filter_var($file, FILTER_VALIDATE_URL)) {
            $file =  App::getRootPath() . "public" . $file;
        }
        $folder = dirname($file);
        $m3u8Name = basename($file);
        $storage = sysconf('storage_type') ?: 'local';

        Db::name('task_m3u8')->where('id', "eq", $row["id"])->update([
            "status" => 4,
        ]);

        Db::startTrans();

        try {

            $m3u8Url = "";
            foreach (scandir($folder) as $f) {

                $filePath = $folder . '/' . $f;

                // 只传本任务的产物，同目录下可能还有别的视频的转码文件
                if (!is_file($filePath) || !$this->is_task_output($f, $m3u8Name)) {
                    continue;
                }
                $isPlaylist = ($f === $m3u8Name);

                $dirname = basename(dirname($filePath));
                $path = "m3u8/{$dirname}/";

                // 存储引擎跟随后台「文件存储引擎」配置：oss / qiniu 上传到云端，local 存到 public/upload
                $info = \library\File::instance($storage)->save(($path . $f), file_get_contents($filePath));
                if (!$info) {
                    throw new Exception("upload failed pls check log file");
                }
                if ($isPlaylist) {
                    // 本地存储在命令行下拿不到站点域名（驱动会给出 ./upload/...），
                    // 统一存站点相对路径 /upload/...，与后台上传原始视频的路径格式一致
                    $m3u8Url = $storage === 'local' ? "/upload/{$path}{$f}" : $info['url'];
                }
            }

            if ($m3u8Url === "") {
                throw new Exception("m3u8 file not found in {$folder}");
            }

            // 分片先传、播放列表地址最后落库：状态到 5 时，播放列表引用的分片一定都在了
            Db::name('task_m3u8')->where('id', "eq", $row["id"])->update([
                "status" => 5,
                "path" => $m3u8Url,
            ]);

            Db::commit();
        } catch (\Exception $e) {

            Db::rollback();
            Db::name('task_m3u8')->where('id', "eq", $row["id"])->update([
                "status" => -2,
                "remark" => $e->getMessage(),
            ]);
            \think\facade\Log::error("upload from id:{$row['id']}, err:" . $e->getMessage());
        }
    }

    public function update()
    {

        $rows = Db::name('task_m3u8')
            ->where('status', "eq", 5)
            ->order("addtime asc")
            ->select();

        if (!$rows) {
            \think\facade\Log::info("update no record found");
            return;
        }

        foreach ($rows as $row) {

            if ($row["type"] == 1) {

                $update = ["m3u8_url" => $row["path"]];

                // 截首帧做封面，失败不影响转码结果；本地存储的 /upload/... 要换算成磁盘路径交给 ffmpeg
                $frameSrc = filter_var($row['path'], FILTER_VALIDATE_URL)
                    ? $row['path']
                    : App::getRootPath() . "public" . $row['path'];
                $firstFrameRes = doCaptureFirstFrameFromM3U8($frameSrc);
                if($firstFrameRes["success"]) {
                    $update["m3u8_url_first_frame"] = $firstFrameRes["message"];
                } else {
                    \think\facade\Log::warning("capture first frame failed, task:{$row['id']}, " . $firstFrameRes["message"]);
                }

                DB::table('video')->where("id", $row["oid"])->update($update);

                $video = DB::table('video')->where("id", $row["oid"])->find();

                DB::table('videolist')->where("id", $video["pid"])->update(["m3u8_cnt" => Db::raw("m3u8_cnt+1")]);
            }

            DB::table('task_m3u8')->where("id", $row['id'])->update([
                "status" => 6
            ]);
        }
    }

    /**
     * 删除无用原始文件 - 释放服务器空间
     */
    public function delete_ori_path() {

        $rows = Db::name('task_m3u8')
            ->where('status', 6)
            ->where('is_delete_ori_path', "eq", 1)
            // ->where('mode', "eq", 2)
            ->order("addtime asc")
            ->select();

        if (!$rows) {
            \think\facade\Log::info("delete_ori_path no record found");
            return;
        }

        foreach($rows as $row) {
            // 原始视频：只删本机文件，远程 URL 不动
            $file = $row["ori_path"];
            if (!filter_var($file, FILTER_VALIDATE_URL)) {
                $this->handle_delete_ori_path(App::getRootPath() . "public" . $file);
            }

            if($row["mode"] == 1 && $row["temp_path"]) {
                // 本地转码：m3u8 与分片已上传到 OSS，删掉本机的临时产物
                $m3u8 = App::getRootPath() . "public" . $row["temp_path"];
                $folder = dirname($m3u8);
                foreach (is_dir($folder) ? scandir($folder) : [] as $f) {
                    if ($this->is_task_output($f, basename($m3u8))) {
                        $this->handle_delete_ori_path($folder . '/' . $f);
                    }
                }
            }

            DB::table('task_m3u8')->where("id" , $row["id"])->update([
                "is_delete_ori_path" => "2"
            ]);
        }

    }

  
    /**
     * 是否是这个任务转码出来的文件（命名规则见 common.php 的 convert_mp42hls / convert_mp42hls_abr）
     *
     *   abc.m3u8                           播放列表（多码率时是主播放列表）
     *   abc_000.ts                         单码率的分片
     *   abc_720p.m3u8、abc_720p_000.ts     多码率各档的播放列表和分片
     *
     * @param string $file     文件名
     * @param string $m3u8Name 任务的播放列表文件名，如 abc.m3u8
     */
    private function is_task_output($file, $m3u8Name) {
        if ($file === $m3u8Name) {
            return true;
        }
        $prefix = pathinfo($m3u8Name, PATHINFO_FILENAME);
        return strpos($file, $prefix . '_') === 0 && preg_match('/\.(ts|m3u8)$/', $file);
    }

    public function handle_delete_ori_path($path) {

        if(file_exists($path)) {
            unlink($path);
        }
    }
}
