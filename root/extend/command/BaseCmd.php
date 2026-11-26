<?php
namespace command;

use Exception;
use think\console\Command;
use think\console\Input;
use think\console\input\Option;
use think\console\Output;
use think\Db;

class BaseCmd extends Command
{
    public function __construct($name = null){
        parent::__construct($name); 
		ini_set('max_execution_time', '0');
		ini_set('memory_limit','2048M'); 
        $this->addOption('expire_ttl', null, Option::VALUE_OPTIONAL, 'Global lock expire time seconds', 0);
    }    

    protected function execute(Input $input, Output $output)
    {  
        if(!$this->getName()){
            $this->setName(basename(__CLASS__));
        }
        $name = $this->getName();
        try{
            // $expire_ttl = $input->getOptions()['expire_ttl'];
            // if($expire_ttl>0){
            //     $lock_ley = "tpAdminCmd:".$name; 
            //     $redis = redis_client();  
            //     $suc = $redis->setnx($lock_ley, 1);
            //     if(!$suc){ 
            //         \think\facade\Log::error("cmd {$name} get run lock failed");
            //         return;   
            //     }  
            //     $redis->expire($lock_ley, $expire_ttl);   
            //     \think\facade\Log::debug("cmd lock_ley:".$lock_ley. ',expire_ttl:'.$expire_ttl);
            // }
            $this->do_execute($input, $output); 
            // if($expire_ttl>0){
            //     $redis->del($lock_ley);  
            // }
        } catch (\Exception $e){ 
            $msg = $e->getMessage();
            $file = $e->getFile();
            $line = $e->getLine();
            \think\facade\Log::error("execute name:{$name}, file:{$file}, line:{$line}, msg:{$msg}"); 
        } 
    }

    /**
     * 执行指令
     * @param Input  $input
     * @param Output $output
     * @return null|int
     * @throws \LogicException
     * @see setCode()
     */
    protected function do_execute(Input $input, Output $output)
    {
        throw new \LogicException('You must override the do_execute() method in the concrete command class.');
    }
}
