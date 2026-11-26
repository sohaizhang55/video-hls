<?php

namespace app\admin\model;

use think\Model;

class Config extends Model
{
    /**
     * 把后台配置的站点图标复制成 public/favicon.png 与 favicon.ico
     */
    public function copy_site_icon(){

        $imagePath =  get_filesystem_domain() . sysconf("site_icon");
        $newPath =  ROOT_PATH . "/public/";
        $ext = '.png';
        $newName  = $newPath."favicon".$ext;

        $copied = copy($imagePath , $newName);

        $ext2 = '.ico';
        $newName2  = $newPath."favicon".$ext2;

        $copied2 = copy($imagePath , $newName2);

        if ((!$copied) || (!$copied2)) 
        {
            return ['code' => -1 , 'info' => "失败"];
        }
        else
        { 
            return ['code' => 0 , 'info' => "成功"];
        }
    }
}
