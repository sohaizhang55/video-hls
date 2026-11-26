# coding: utf-8

import os
import datetime
import time
import logging
from logging import handlers
print('============================================')
print('ts:%s' % time.strftime('%Y-%m-%d %H:%M:%S'))

project_dir =  os.path.dirname(os.path.dirname((os.path.abspath(__file__)))) 
tools_dir = os.path.join(project_dir, 'tools')
logs_dir = os.path.join(project_dir, 'logs', 'tools')
 


def logger(fiel_name='tools.log'):
    fmt = "[%(levelname)s] [%(asctime)s] [%(name)s-%(funcName)s-%(lineno)d] %(message)s"
    datefmt = "%Y%m%d-%H:%M:%S" 
    format_str = logging.Formatter(fmt, datefmt)
    log_file = os.path.join(logs_dir, fiel_name)

    log = logging.getLogger()
    th = handlers.TimedRotatingFileHandler(log_file, 'midnight', 1, 2)  
    th.setFormatter(format_str)  
    log.addHandler(th)   
    log.setLevel(logging.INFO)
    return log
