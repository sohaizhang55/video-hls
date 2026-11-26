<?php

namespace app\index\controller;

use library\Controller;

/**
 * 应用入口：没有前台页面，直接进入管理后台
 * Class Index
 * @package app\index\controller
 */
class Index extends Controller
{
    public function index()
    {
        $this->redirect('@admin');
    }
}
