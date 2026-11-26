# coding: utf-8
"""
守护后台常驻任务：由 crontab 每分钟调用一次。

每个任务交给 loop_process.py 以固定间隔循环执行 `php think <命令>`；
发现某个任务的循环进程不在了，就重新拉起。
"""

import os
import utils
import conf

logger = utils.logger(os.path.basename(__file__) + '.log')

project_dir = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
think = os.path.join(project_dir, 'root', 'think')
loop_script = os.path.join(project_dir, 'tools', 'loop_process.py')

# [命令, 间隔秒数]
loop_cmd = [
    ["%s %s xtask:start" % (conf.php_bin, think), 60],   # ThinkAdmin 任务队列
    ["%s %s TaskM3u8" % (conf.php_bin, think), 10],      # 视频转 m3u8
]

for cmd, interval in loop_cmd:
    # 按 loop_process.py 的完整路径 + 命令匹配，同机多套部署互不干扰
    pid = os.popen("ps -ef | grep '%s' | grep '%s ' | grep -v grep | awk '{print $2}'" % (loop_script, cmd)).read()
    logger.info('check %s pid==%s' % (cmd, pid))
    if not pid:
        launch = '''python %s "%s" "%s" >/dev/null 2>&1 &''' % (loop_script, cmd, interval)
        logger.info("launch: %s" % launch)
        os.system(launch)
