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

use app\admin\service\NodeService;
use library\Controller;
use library\tools\Data;
use think\Console;
use think\Db;
use think\exception\HttpResponseException;


include dirname(dirname(dirname(__FILE__))) . '/lib/GoogleAuthenticator.php';

/**
 * 系统公共操作
 * Class Index
 * @package app\admin\controller
 */
class Index extends Base
{

    const CLASS_COMMENT = "/***系统公共操作*ClassIndex*@packageapp\admin\controller*/";

    const METHOD_COMMENT = [
        "main" => "/***后台环境信息*@authtrue*@menutrue*/",
        "clearruntime" => "/***清理运行缓存*@authtrue*/",
        "buildoptimize" => "/***压缩发布系统*@authtrue*/",
    ];


    /**
     * 显示后台首页
     * @throws \ReflectionException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function index()
    {   
        $this->title = '系统管理后台';
        NodeService::applyUserAuth(true);
        $this->menus = NodeService::getMenuNodeTree();
        if (empty($this->menus) || !NodeService::islogin()) {
            $this->redirect('@admin/login');
        } else {
            $this->fetch();
        }
    }
     
    /**
     * 后台环境信息
     * @auth true
     * @menu true
     */
    public function main()
    {  


        // $date = input("date", time()); //日期 timestamp eg: 1636971594
        // $month = input('month',  time());
        // $day = input('day',  time());
       
        // $month = (date('Y-m', $month)); // eg : 2021-11-16
        // $day = (date('Y-m-d', $day)); // eg : 2021-11-16
       
        $this->think_ver = \think\App::VERSION;
        $this->mysql_ver = Db::query('select version() as ver')[0]['ver'];

        // 内容与转码统计
        $this->videolist_total = Db::name('videolist')->count();
        $this->video_total     = Db::name('video')->count();
        $this->task_pending    = Db::name('task_m3u8')->where('status', 'in', [1, 2, 3, 4, 7])->count();
        $this->task_done       = Db::name('task_m3u8')->where('status', 'in', [5, 6])->count();
        $this->task_failed     = Db::name('task_m3u8')->where('status', '<', 0)->count();

        $this->fetch();
    }

    /**
     * 修改密码
     * @param integer $id
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\exception\PDOException
     */
    public function pass($id)
    {
        $this->applyCsrfToken();
        if (intval($id) !== intval(session('admin_user.id'))) {
            $this->error('只能修改当前用户的密码！');
        }
        if (!NodeService::islogin()) {
            $this->error('需要登录才能操作哦！');
        }
        if ($this->request->isGet()) {
            $this->verify = true;
            $this->_form('SystemUser', 'admin@user/pass', 'id', [], ['id' => $id]);
        } else {
            $data = $this->_input([
                'password'    => $this->request->post('password'),
                'repassword'  => $this->request->post('repassword'),
                'oldpassword' => $this->request->post('oldpassword'),
            ], [
                'oldpassword' => 'require',
                'password'    => 'require|min:4',
                'repassword'  => 'require|confirm:password',
            ], [
                'oldpassword.require' => '旧密码不能为空！',
                'password.require'    => '登录密码不能为空！',
                'password.min'        => '登录密码长度不能少于4位有效字符！',
                'repassword.require'  => '重复密码不能为空！',
                'repassword.confirm'  => '重复密码与登录密码不匹配，请重新输入！',
            ]);
            $user = Db::name('SystemUser')->where(['id' => $id])->find();
            if (md5($data['oldpassword']) !== $user['password']) {
                $this->error('旧密码验证失败，请重新输入！');
            }
            $result = NodeService::checkpwd($data['password']);
            if (empty($result['code'])) $this->error($result['msg']);
            if (Data::save('SystemUser', ['id' => $user['id'], 'password' => md5($data['password'])])) {
                $this->success('密码修改成功，下次请使用新密码登录！', '');
            } else {
                $this->error('密码修改失败，请稍候再试！');
            }
        }
    }

    /**
     * 修改用户资料
     * @param integer $id 会员ID
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\exception\PDOException
     */
    public function info($id = 0)
    {
        if (!NodeService::islogin()) {
            $this->error('需要登录才能操作哦！');
        }
        $this->applyCsrfToken();
        if (intval($id) === intval(session('admin_user.id'))) {
            $this->_form('SystemUser', 'admin@user/form', 'id', [], ['id' => $id]);
        } else {
            $this->error('只能修改登录用户的资料！');
        }
    }

    /**
     * 清理运行缓存
     * @auth true
     */
    public function clearRuntime()
    {
        if (!NodeService::islogin()) {
            $this->error('需要登录才能操作哦！');
        }
        try {
            Console::call('clear');
            Console::call('xclean:session');
            $this->success('清理运行缓存成功！');
        } catch (HttpResponseException $exception) {
            throw $exception;
        } catch (\Exception $e) {
            $this->error("清理运行缓存失败，{$e->getMessage()}");
        }
    }

    /**
     * 压缩发布系统
     * @auth true
     */
    public function buildOptimize()
    {
        if (!NodeService::islogin()) {
            $this->error('需要登录才能操作哦！');
        }
        try {
            Console::call('optimize:route');
            Console::call('optimize:schema');
            Console::call('optimize:autoload');
            Console::call('optimize:config');
            $this->success('压缩发布成功！');
        } catch (HttpResponseException $exception) {
            throw $exception;
        } catch (\Exception $e) {
            $this->error("压缩发布失败，{$e->getMessage()}");
        }
    }


    // public function Update($isreturn)
    // {
    //     $version = config("version");
    //     $isHtml = $isreturn?0:1;
    //     $check_host = 'http://sq.251zy.com/update_version.php?version='.$version.'&ip='.$_SERVER['HTTP_HOST'].'&ishtml='.$isHtml;
    //     $con = file_get_contents($check_host);
    //     session('check_update_version',1);
    //     if($isreturn ) return $con;

    //     echo $con;die;
    // }


    public function clear()
    {
        $isVersion = $this->Update(0);
    }

    /**
     * 修改谷歌验证
     */
    public function google($id)
    {
        $this->applyCsrfToken();
        if (intval($id) !== intval(session('admin_user.id'))) {
            $this->error('只能修改当前用户！');
        }
        if (!NodeService::islogin()) {
            $this->error('需要登录才能操作哦！');
        }
        $userinfo = Db::name('system_user') 
            ->where(['id' => session('admin_user.id')])
            ->find();
        if ($this->request->isGet()) {
            $this->verify = true;
            $ga = new \Lib\GoogleAuthenticator;
            $key = $ga->createSecret(); 
            session('google_secret', $key);
            $qrCodeUrl = $ga->getQRCodeGoogleUrl('video-hls-admin:'.$id, $key, 'admin'.date('YmdHis'));
            $data = ['id'=>$id, 'key'=>$key, 'qrCodeUrl'=>$qrCodeUrl, 'username'=>$userinfo['username'],
                'google_secret'=>$userinfo['google_secret']];
            $this->_form('SystemUser', 'admin@user/google', 'id', [], $data);
        } else {
            $code    = input('code');
            $key    = session('google_secret');
            if(!$key)   $this->error('请刷新，key失效');
            $user = Db::name('SystemUser')->where(['id' => $id])->find();
            if($user['google_secret']){
                $ga = new \Lib\GoogleAuthenticator;
                if(!$code) {   
                    $this->error('请输入验证码');
                }  
                if(is_encrypt_key($userinfo['google_secret']))  
                    $userinfo['google_secret'] = decrypt_key($userinfo['google_secret']);
                $suc = $ga->verifyCode($userinfo['google_secret'], $code, 10);    // 5*30秒 时钟容差 
                if(!$suc)	{ 
                    $this->error('验证码错误');
                }    
                Db::name('SystemUser')->where(['id'=>$id])->update(['google_secret'=>'']); 
                \think\facade\Log::info("user:{$userinfo['username']} cancel google code");
                $this->success('操作成功！', '');

            }else{
                $ga = new \Lib\GoogleAuthenticator;
                if(!$key || !$code) {   
                    $this->error('验证码错误1');
                }  
                $suc = $ga->verifyCode($key, $code, 10);    // 5*30秒 时钟容差 
                if(!$suc)	{  
                    $this->error('验证码错误2');
                }   
		        $key = encrypt_key($key);
                Db::name('SystemUser')->where(['id'=>$id])->update(['google_secret'=>$key]);  
                \think\facade\Log::info("user:{$userinfo['username']} bind google code");
                $this->success('操作成功！', '');
            }
        }
    }

    /**
     * welcome modal 弹窗
     */
    public function welcome()
    {
        $this->fetch();
    }

}
