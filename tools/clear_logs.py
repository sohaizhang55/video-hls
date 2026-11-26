# coding: utf-8


import os 
import time
import utils 
logger = utils.logger(os.path.basename(__file__) + '.log') 

project_dir =  os.path.dirname(os.path.dirname((os.path.abspath(__file__))))   

def del_logs(): 
    days=20
    def expire(file, days):
        time_of_last_access = os.path.getmtime(file)
        age_in_days = (time.time() - time_of_last_access) / (60 * 60 * 24)
        # print('file:%s, days:%s' % (file, age_in_days))
        if age_in_days > days:
            return True
        return False

    def del_one(path, ext):
        logger.info('path:%s' % path)
        if not os.path.exists(path):
            return
        for name in os.listdir(path):
            if name == '.ignore':
                continue 
            if ext and not name.endswith(ext):
                continue
            full_path = os.path.join(path, name)
            if not expire(full_path, days):
                continue
            if os.path.isfile(full_path):
                os.system("rm -f %s" % full_path)
                logger.info('expire file:%s' % full_path)
            elif os.path.isdir(full_path):
                os.system('rm -rf %s' % full_path)
                logger.info('expire dir:%s' % full_path)
    
    path = os.path.join(project_dir, 'root', 'runtime', 'log') 
    del_one(path, '')

def main(): 
    del_logs()

if __name__ == '__main__':
    main()