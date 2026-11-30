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

namespace app\admin\controller;

use Exception;
use think\Db;
use think\facade\Request;

/**
 * 视频 
 * Class video
 * @package app\admin\controller
 */
class Video extends Base
{
  
    const CLASS_COMMENT = "/***Video*ClassVideo*@packageapp\admin\controller*/";

    const METHOD_COMMENT = [
        "videolist" => "/***短剧管理*@authtrue*@menutrue*/",
        "videolist_add" => "/***新增,编辑短剧*@authtrue*/",
        "video_category" => "/***短剧分类*@authtrue*/",
        "video_category_add" => "/***新增,编辑短剧分类*@authtrue*/",
        "video" => "/***剧集*@authtrue*/",
        "video_add" => "/***新增,编辑剧集*@authtrue*/",
        "task_m3u8" => "/***视频转码任务*@authtrue*@menutrue*/",
        "task_m3u8_redo" => "/***视频转码任务重置*@authtrue*/",
        "video_adddd" => "/***短剧地区*@authtrue*/",
        "video_adddd_add" => "/***新增,编辑短剧地区*@authtrue*/",
        "task_m3u8_config" => "/***转码设置*@authtrue*/",
    ];


     /**
     * 视频配置
     * @auth true
     * @menu true
     */
    public function videolist()
    {

        $this->title = '视频配置';

        $query = $this->_query('videolist')->alias('a');
        $where = [];

        $status = input("status" , 0);
          
        if(input('name/s',''))$where[] = ['a.name','like','%' . input('name/s','') . '%'];  
        if(input('id/s',''))$where[] = ['a.id','eq', input('id/s','')];  
        if(input('type/s',''))$where[] =  ['a.type','like','%' . input('type/s','') . '%']; 
        if(input('lang/s',''))$where[] = ['a.lang','eq', input('lang/s','')];   
        if(input('ishot/s',''))$where[] = ['a.ishot','eq', input('ishot/s','')];  
        if(input('addtime/s','')){
            $arr = explode(' - ',input('addtime/s',''));
            $where[] = ['a.addtime','between',[strtotime($arr[0]),strtotime($arr[1])+86400]]; 
        }
        if($status)$where[] = ['a.status','eq', $status];  

        
        list($limit, $page) = $this->input_limit_page();

        $result = $query->where($where)     
            ->order("id desc")
            ->page(true, false , false , $limit);         

        foreach($result["list"] as &$row) {
            $row["type"] = tag_decode($row["type"]);
            $row["adddd"] = tag_decode($row["adddd"]);

        }

        $videolist_type_name = [];
        foreach(DB::table('video_category')->select() as $r) {
            $videolist_type_name[$r["id"]] = my_decode($r["name"] , true)[$this->sys_lang] ?? "";
        }

        $videolist_adddd_name = [];
        foreach(DB::table('video_adddd')->select() as $r) {
            $videolist_adddd_name[$r["id"]] = my_decode($r["name"] , true)[$this->sys_lang] ?? "";
        }


        $this->videolist_lx_name = config("const.videolist_lx_name");
        $this->videolist_type_name = $videolist_type_name;
        $this->videolist_adddd_name = $videolist_adddd_name;
        $this->videolist_ishot_name = config("const.videolist_ishot_name");
        $this->status_name = config("const.videolist_status_name");
        $this->lang_list = model("LangConf")->lang_list();

        $this->assign("sys_lang", $this->sys_lang); 

        return $this->fetch('', $result);
    }
    /**
     * 新增,编辑视频
     * @auth true
     */
    public function videolist_add() {

        $this->title = '新增/编辑视频';

        $id = input('id/d', 0);
        if(request()->isPost()){

            
            $name = input('name', "");
            $lx = input('lx', 1);
            $type = input('type', []);
            $adddd = input('adddd', []);
            $yearq = input('yearq', "");
            $img = input('img', "");
            $text = input('text', "");
            $story = input('story', "");
            $info = input('info', "");
            $ishot = input('ishot', 2);
            $status = input('status', 1);
            $lang = input('lang', 'zh_CN');
            $sum = input('sum', 1);
            $follow_adjust = input('follow_adjust', 0);


            $data = [
                'name'=> ($name), 
                'lx'=> $lx, 
                'type' => tag_encode($type),
                'adddd' => tag_encode($adddd),
                'yearq' => $yearq,
                'img' => ($img),
                'text' => ($text),
                'story' => ($story),
                'info' => ($info),
                'ishot' => $ishot,
                'status' => $status,
                'lang' => $lang,
                'sum' => $sum,
                'follow_adjust' => $follow_adjust,
            ]; 

            if($id){
                $data["updatetime"] = time();
                Db::name("videolist")->where('id', $id)->update($data);
            } else{
                $data["createtime"] = time();
                Db::name("videolist")->insert($data);
            }    
            sysoplog('新增/编辑视频');
            $this->success("操作成功"); 
        }
        $row = [];
        if($id){
            $row = Db::name('videolist')->where(['id'=>$id])->find();
            if($row) {
                $row["type"] = tag_decode($row["type"]);
                $row["adddd"] = tag_decode($row["adddd"]);
            }
        }
        
        $this->row = $row;
        $this->langlist = model("admin/LangConf")->lang_list(); 
   
        $videolist_type_name = [];
        foreach(DB::table('video_category')->select() as $r) {
            $videolist_type_name[$r["id"]] = my_decode($r["name"] , true)[$this->sys_lang] ?? "";
        }

        $videolist_adddd_name = [];
        foreach(DB::table('video_adddd')->select() as $r) {
            $videolist_adddd_name[$r["id"]] = my_decode($r["name"] , true)[$this->sys_lang] ?? "";
        }


        $this->videolist_lx_name = config("const.videolist_lx_name");
        $this->videolist_type_name = $videolist_type_name;
        $this->videolist_adddd_name = $videolist_adddd_name;
        $this->videolist_ishot_name = config("const.videolist_ishot_name");
        $this->status_name = config("const.videolist_status_name");

        return $this->fetch();

    }
    public function video_category() {

        $this->title = '视频分类';

        $query = $this->_query('video_category')->alias('a');
        $where = [];

        $name = input('name', "");

        if($name)$where[] = ['a.name', 'like', "%" .$name . "%"];
        
        list($limit, $page) = $this->input_limit_page();

        $result = $query->where($where) 
            ->order('a.sort desc')    
            ->page(true, false , false , $limit);     

        foreach($result["list"] as &$row) {
            $row["name"] = my_decode($row["name"]);
        }

        $this->assign("sys_lang", $this->sys_lang);
        $this->status_name = config("const.video_category_status_name");
        return $this->fetch('', $result);

    }


    public function video_category_add() {

        $this->title = '新增/编辑视频分类';

        $id = input('id/d', 0);
        if(request()->isPost()){
            $name = input('name', []);
            $pid = input('pid/f', 0);
            $status = input('status/f', 1);
            $sort = input('sort/f', 0);

            $data = ['name'=> json_encode($name , true),"status" => $status , 'pid'=> $pid, 'sort' => $sort]; 

            if($id) Db::name("video_category")->where('id', $id)->update($data);
            else    Db::name("video_category")->insert($data);
            sysoplog('新增/编辑视频分类');
            $this->success("操作成功"); 
        }
        $row = [];
        if($id){
            $row = Db::name('video_category')->where(['id'=>$id])->find();
            if($row) {
                $row["name"] = my_decode($row["name"]);
            }
        }
        
        $this->row = $row;
        $this->langlist = model("admin/LangConf")->lang_list(); 
        $this->status_name = config("const.video_category_status_name");

        return $this->fetch();

    }

    public function video() {

        $pid = input("pid" , 0);
        $name = input("name" , '');
        $id = input("id" , 0);
        if($pid == 0) $this->error("请选择影片");

        $this->title = '章节';

        $query = $this->_query('video')->alias('a');
        $where = [];
        if($pid) $where[] = ["pid" , "=" , $pid];
        if($name) $where[] = ["name" , "like" , "%$name%"];
        if($id) $where[] = ["id" , "=" , $id];
        list($limit, $page) = $this->input_limit_page();

        $result = $query->where($where) 
            ->order('a.weigh desc')    
            ->page(true, false , false , $limit);     

        $this->assign("sys_lang", $this->sys_lang);
        $this->assign("pid", $pid);
        $this->status_name = config("const.video_status_name");

        return $this->fetch('', $result);
    }


    public function video_add() {

        $this->title = '新增/编辑章节';

        $id = input('id/d', 0);
        $pid = input('pid/f', 0);
        $default_lang = input('default_lang/s', "");
        $pname = "";

        $row = [];

        if($pid){
            $prow = Db::name('videolist')->where(['id'=>$pid])->find();
            if($prow) {
                $pname = $prow["name"];
                $default_lang = $prow['lang'];
            }
        }

        if($id){
            $row = Db::name('video')->where(['id'=>$id])->find();
            if($row) {
                $pid = $row['pid'];
            }
        }

        if(request()->isPost()){
            $name = input('name', "");
            $img = input('img', "");
            $weigh = input('weigh', 0);
            $videourl = input('videourl', "");
            $info = input('info', "");
            $status = input('status', 1);
            $lang = input('lang', 'zh_CN');

            $data = [
                'name'=> ($name),
                'img'=> ($img),
                "weigh" => $weigh , 
                "videourl" => $videourl , 
                "info" => $info , 
                "status" => $status , 
                'pid'=> $pid, 
                'lang'=> $lang, 
            ]; 


            DB::startTrans();

            try{

                if($id) {

                    $data["updatetime"] = time();
                    Db::name("video")->where('id', $id)->update($data);
    
                    if($videourl != "" && $videourl != $row["videourl"]) {
                        DB::table("task_m3u8")->insert([
                            "ori_path" => $videourl,
                            "type" => 1,
                            "oid" => $id,
                            "addtime" => time(),
                            "mode" => sysconf('task_m3u8_mode'),
                            // 码率档位在建任务时定下来，之后改后台默认值不影响已排队的任务
                            "abr_levels" => sysconf('task_m3u8_abr_levels'),
                        ]);
                    }
                   
    
                } else {
                    $data["addtime"] = time();
                    $id = Db::name("video")->insertGetId($data);
    
                    if($videourl != "") {
                        DB::table("task_m3u8")->insert([
                            "ori_path" => $videourl,
                            "type" => 1,
                            "oid" => $id,
                            "addtime" => time(),
                            "mode" => sysconf('task_m3u8_mode'),
                            // 码率档位在建任务时定下来，之后改后台默认值不影响已排队的任务
                            "abr_levels" => sysconf('task_m3u8_abr_levels'),
                        ]);
                    }
    
                } 

                Db::commit();
            }catch(Exception $e) {
                Db::rollback();
                \think\facade\Log::error("video_add err :" . $e->getMessage());
                $this->error("操作失败");
            }
  
            sysoplog('新增/编辑章节');
            $this->success("操作成功"); 
        }
   
        $this->row = $row;
        $this->langlist = model("admin/LangConf")->lang_list(); 
        $this->status_name = config("const.video_status_name");

        $this->uploadMaxFilesize = ini_get('upload_max_filesize');
        $this->postMaxSize = ini_get('post_max_size');
        $this->memoryLimit = ini_get('memory_limit');
        $this->maxExecutionTime = ini_get('max_execution_time');
        $this->maxInputTime = ini_get('max_input_time');

        $this->assign("pid", $pid);
        $this->assign("default_lang", $default_lang);
        $this->assign("pname", $pname);

        return $this->fetch();

    }

    public function task_m3u8() {

        $this->title = '视频解码任务';

        $query = $this->_query('task_m3u8')->alias('a');
        $where = [];

        if(input('id/d',''))$where[] = ['a.id', '=', input('id/d','')];
        if(input('oid/d',''))$where[] = ['a.oid', '=', input('oid/d','')];
        if(input('status/d',''))$where[] = ['a.status', '=', input('status/d','')];
        
        list($limit, $page) = $this->input_limit_page();

        $result = $query->where($where) 
            ->order("id desc")
            ->page(true, false , false , $limit);   
            
        foreach($result["list"] as &$row) {
            $oname = "";
            switch($row["type"]) {
                case 1:
                    $video = DB::table('video')->alias("v")
                        ->field("v.name , vl.name as oname")
                        ->leftJoin("videolist vl" , "vl.id=v.pid")
                        ->where("v.id" , $row["oid"])->find();
                    $oname = $video["oname"] . "-" . $video["name"];
            }

            $row["oname"] = $oname;
        }

        $this->assign("mode_name", config("const.task_m3u8_mode_name"));
        $this->assign("status_name", config("const.task_m3u8_status_name"));
        $this->assign("type_name", config("const.task_m3u8_type_name"));    
        return $this->fetch('', $result);

    }

    /**
     * 重置任务重新转码，可以重新选择码率
     *
     * 转码完成后原片会被清理（delete_ori_path），本机原片不在了就重转不了，直接拒绝；
     * 原片是 http(s) 地址的不会被清理，可以重置。
     */
    public function task_m3u8_redo() {

        $id = input("id/d" , 0);
        $row = DB::table('task_m3u8')->where("id" , $id)->find();
        if (!$row) {
            $this->error("任务不存在");
        }

        $isRemote = filter_var($row["ori_path"], FILTER_VALIDATE_URL);
        if (!$isRemote && !is_file(env('root_path') . "public" . $row["ori_path"])) {
            $this->error("原始视频已被清理，无法重新转码，请在剧集里重新上传视频");
        }

        if ($this->request->isGet()) {
            $this->assign("vo", $row);
            $this->assign("abr_supported", implode(',', array_keys(hls_abr_bitrates())));
            return $this->fetch();
        }

        $abrLevels = $this->abr_levels_input(input("abr_levels", ""));

        DB::table('task_m3u8')
        ->where("id" , $id)
        ->update([
            "path" => "",
            "status" => 1,
            "temp_path" => "",
            "remark" => "",
            "cost_time" => 0,
            "abr_levels" => $abrLevels,
        ]);

        $this->success("操作成功", "");

    }

    /**
     * 校验并整理表单里填的码率档位，如 "1080，720 480" → "480,720,1080"；空 = 单码率
     * 填了不支持的档位直接报错，不要等到转码时才失败
     */
    private function abr_levels_input($value) {
        try {
            return implode(',', parse_abr_levels($value));
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
    }

    public function video_adddd() {

        $this->title = '视频地区';

        $query = $this->_query('video_adddd')->alias('a');
        $where = [];
        
        list($limit, $page) = $this->input_limit_page();

        $result = $query->where($where) 
            ->order('a.sort desc')    
            ->page(true, false , false , $limit);     

        foreach($result["list"] as &$row) {
            $row["name"] = my_decode($row["name"]);
        }

        $this->assign("sys_lang", $this->sys_lang);
        $this->status_name = config("const.video_adddd_status_name");
        return $this->fetch('', $result);

    }


    public function video_adddd_add() {

        $this->title = '新增/编辑视频地区';

        $id = input('id/d', 0);
        if(request()->isPost()){
            $name = input('name', []);
            $status = input('status/f', 1);
            $sort = input('sort/f', 0);

            $data = ['name'=> json_encode($name , true),"status" => $status , 'sort' => $sort]; 

            if($id) Db::name("video_adddd")->where('id', $id)->update($data);
            else    Db::name("video_adddd")->insert($data);
            sysoplog('新增/编辑视频地区');
            $this->success("操作成功"); 
        }
        $row = [];
        if($id){
            $row = Db::name('video_adddd')->where(['id'=>$id])->find();
            if($row) {
                $row["name"] = my_decode($row["name"]);
            }
        }
        
        $this->row = $row;
        $this->langlist = model("admin/LangConf")->lang_list(); 
        $this->status_name = config("const.video_adddd_status_name");

        return $this->fetch();

    }

       /**
     * 转码配置
     * @auth true
     */
    public function task_m3u8_config()
    {  
        $this->title = "转码配置";

        if(request()->isPost()){   
            $post = Request::post();  
            $type = $post["type"];
            unset($post["type"]);

            switch($type) {
                case "common":
                    if (isset($post['task_m3u8_abr_levels'])) {
                        $post['task_m3u8_abr_levels'] = $this->abr_levels_input($post['task_m3u8_abr_levels']);
                    }
                    if($post['task_m3u8_mode'] == 2) {
                        $config = [
                            'aliyun_mts_region_id',
                            'aliyun_mts_access_key_id',
                            'aliyun_mts_access_key_secret',
                            'aliyun_mts_endpoint',
                            'aliyun_mts_bucket',
                            'aliyun_mts_template_group_id',
                            'aliyun_mts_pipeline_id',
                        ];
                        foreach($config as $c) {
                            $val = sysconf($c);
                            if(!$val)  $this->error("请确保阿里云MTS配置完整");
                        }
                       
                    }
                    break;
                case "aliyun_mts" :
                    break;
            }

            foreach ($post as $key => $value) { 
                sysconf($key, $value);
            }
            return $this->success('操作成功!');
        }   
        return $this->fetch();
    }

   
}