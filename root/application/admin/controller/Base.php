<?php

namespace app\admin\controller;
use library\Controller;
use think\Db;


class Base extends Controller{
    protected $sys_lang = 'zh_CN'; 
    protected $machine_lang_list = ["en_US" , "zh_CN"]; //为了解决之前的后台显示机器有些只有英文或中文导致空

    protected function input_limit_page(){
        $page = input('page/d', 1);
        $limit = input('limit/d', 10);
        if($page < 1)   $page =1;
        if($limit <1)    $limit = 1;
        return [$limit, $page];
    } 

}