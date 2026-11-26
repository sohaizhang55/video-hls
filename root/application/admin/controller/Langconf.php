<?php

namespace app\admin\controller;

use Exception;
use library\Controller;
use think\Db;
use think\facade\Log;

/**
 * 语言控制
 * Class Langconf
 * @package app\admin\controller
 */
class Langconf extends Controller{

    const CLASS_COMMENT = "/***语言控制*ClassLangconf*@packageapp\admin\controller*/";

    const METHOD_COMMENT = [
        "list" => "/***语言列表*@authtrue*@menutrue*/",
        "add" => "/***添加/编辑语言*@authtrue*/",
    ];

    protected $table = "lang_conf";

    /**
     * 语言列表
     * @auth true
     * @menu true
     */
    public function list()
    {

        $this->title = '语言管理';

        $list = Db::table($this->table)->select();

        $result['list'] = $list;
        $result["langlist"] = model("LangConf")->lang_list();

        return $this->fetch("", $result);
    }


    /**
     * 添加 / 编辑 语言
     *  @auth true
     */
    public function add(){
        $id = input('id/d', 0);

        if(request()->isPost()){
            $value = input('value/s', "");
            $name_s = input('post.name_s', []);
            $is_show = input('is_show/f', 0);

            if(!$value)    return $this->error('value 不可为空');

            $data = [
                "name_s" => $name_s,
                "is_show" => $is_show,
                "value" => $value,
            ];

            if (strpos($value, '-') !== false) {
                return $this->error('value 不可包含 -');
            }

            if(!$id){
                if(Db::table($this->table)->where(['value' => $value])->find()){
                    return $this->error('Value 不可重复');
                }
            }
           
            unset($data['__token__']);

            if($id) Db::name($this->table)->where('id', $id)->update($data);
            else    Db::name($this->table)->insert($data);

            sysoplog('语言修改');
            $this->success("操作成功"); 

        }
        $row = [];
        if($id){
            $row = Db::name($this->table)->where(['id'=>$id])->find();
        }
        $this->row = $row;
        return $this->fetch();
    }
}