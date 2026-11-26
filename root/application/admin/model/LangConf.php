<?php

namespace app\admin\model;

use think\Model;
use think\Db;

class LangConf extends Model
{

    public $table_helper_class = "lang_conf";

    /**
     * @param $is_show 是否列出显示的 默认:true ("all" , "false" , "true") 
     */
    public function lang_list(string $is_show = "true"){
        
        $list = DB::table($this->table_helper_class);
        
        if($is_show == "false") {
            $list = $list->where("is_show" , 0);
        }

        if($is_show == "true") {
            $list = $list->where("is_show" , 1);
        }

        $list = $list->select();

        foreach($list as &$vo){
            $vo['name'] = $vo['name_s'];
            $vo['name_s'] = json_decode($vo['name_s'] , JSON_UNESCAPED_UNICODE);
        }

        return $list;
    }

}
