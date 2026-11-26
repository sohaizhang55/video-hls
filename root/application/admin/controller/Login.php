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

use app\admin\service\CaptchaService;
use app\admin\service\NodeService;
use library\Controller;
use think\Db;
use think\facade\Request;

/**
 * 用户登录管理
 * Class Login
 * @package app\admin\controller
 */
class Login extends Base
{

    const CLASS_COMMENT = "/***用户登录管理*ClassLogin*@packageapp\admin\controller*/";
    
    /**
     * 后台登录入口
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\exception\PDOException
     */
    public function index()
    {
        if (Request::isGet()) {
            if (NodeService::islogin()) {
                $this->redirect('@admin');
            } else {
                $this->title = '系统登录';
                $this->domain = Request::host(true);
                if (!($this->loginskey = session('loginskey'))) session('loginskey', $this->loginskey = uniqid());
                $this->devmode = in_array($this->domain, ['127.0.0.1', 'localhost']) || is_numeric(stripos($this->domain, 'thinkadmin.top'));
                $this->captcha = new CaptchaService();
                $this->fetch();
            }
        } else {
            $data = $this->_input([
                'username' => input('username'), 'password' => input('password'), 
                'google_code' => input("google_code")
            ], [
                'username' => 'require|min:4', 'password' => 'require|min:4',
            ], [
                'username.require' => '登录账号不能为空！',
                'password.require' => '登录密码不能为空！',
                'username.min'     => '登录账号长度不能少于4位有效字符！',
                'password.min'     => '登录密码长度不能少于4位有效字符！',
            ]);
            if (!CaptchaService::check(input('verify'), input('uniqid'))) {
                $this->error('图形验证码验证失败，请重新输入！');
            }
            // 用户信息验证
            $map = ['is_deleted' => '0', 'username' => $data['username']];
            $user = Db::name('SystemUser')->where($map)->order('id desc')->find();
            if (empty($user)) $this->error('登录账号或密码错误，请重新输入!');
            if (md5($user['password'] . session('loginskey')) !== $data['password']) {
                $this->error('登录账号或密码错误，请重新输入!');
            }
            if($user['google_secret']){ 
                include dirname(dirname(dirname(__FILE__))) . '/lib/GoogleAuthenticator.php';
                $google_code = isset($data['google_code'])?$data['google_code']:'';
                if(!$google_code)
                    $this->error('登录失败,请刷新重新输入谷歌验证码!');

                if(is_encrypt_key($user['google_secret']))  
                    $user['google_secret'] = decrypt_key($user['google_secret']);
                $ga = new \Lib\GoogleAuthenticator;  
                $suc = $ga->verifyCode($user['google_secret'], $google_code, 10);    // 5*30秒 时钟容差
                if(!$suc)	{
                    $this->error('谷歌验证码错误！');
                } 
                \think\facade\Log::info("admin login uid:{$user['id']} google_secret");
            }
            if (empty($user['status'])) $this->error('账号已经被禁用，请联系管理员!');
            $token = md5(time().$user['username'].rand(10000,9999999));
            Db::name('SystemUser')->where(['id' => $user['id']])->update([
                'login_at' => Db::raw('now()'), 'login_ip' => Request::ip(), 'login_num' => Db::raw('login_num+1'),
                'token' => $token,
            ]);
            session('loginskey', null);
            session('admin_user', $user);  
            session('login_token', $token);  
            NodeService::applyUserAuth(true);
            sysoplog('系统管理', '用户登录系统成功');
            $this->success('登录成功', url('@admin'));
        }
    }

    /**
     * 退出登录
     */
    public function out()
    {

        $redirect_url = url('@admin/login');
        \think\facade\Session::clear();
        \think\facade\Session::destroy();
       
        $this->success('退出登录成功！', $redirect_url);
    }

    
    public function bindgoogle(){
		$name = input('name');
		$google_secret = Db::name('system_user')->where(['username'=>$name])->value("google_secret"); 
		$bind = $google_secret?1:0;
		echo $bind;
	}
}
