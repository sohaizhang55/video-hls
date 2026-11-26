# coding: utf-8


import os
import datetime
import time
import utils 
logger = utils.logger(os.path.basename(__file__) + '.log') 

project_dir =  os.path.dirname(os.path.dirname((os.path.abspath(__file__))))  

nginx_pid_path = "/usr/local/nginx/logs/nginx.pid"

today = datetime.date.today()
yesterday = today + datetime.timedelta(days=-1)
yesterday = yesterday.strftime('%Y-%m-%d')


def rotate_nginx_logs():
    save_days = 10

    def rotate(log_name='nginx_access.log'):
        logs_path = '%s/logs/' % (project_dir)
        mv_file = os.path.join(logs_path, '%s.%s' % (log_name, yesterday))
        if os.path.exists(mv_file):
            logger.info('aleady exists mv file:%s' % mv_file)
            return
        if not os.path.exists(os.path.join(logs_path, log_name)):
            logger.info('not exists target file:%s' % os.path.join(
                logs_path, log_name))
            return

        formater = "%Y-%m-%d"
        cmd = '''mv %s%s %s%s.$(date -d "yesterday" +%s)''' % (
            logs_path, log_name, logs_path, log_name, formater)
        logger.info(cmd)
        os.system(cmd)
        cmd = '''kill -USR1 `cat %s`''' % nginx_pid_path
        logger.info(cmd)
        os.system(cmd)
        cmd = '''find %s -name "%s.*" -type f -mtime +%s -exec rm {} \\;''' % (
            logs_path, log_name, save_days)
        logger.info(cmd)
        os.system(cmd)

    rotate()  

 

def main():
    rotate_nginx_logs() 

if __name__ == '__main__':
    main()