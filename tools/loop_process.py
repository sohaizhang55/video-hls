# coding: utf-8

import os
import datetime
import time
import sys
import utils 
logger = utils.logger(os.path.basename(__file__) + '.log') 

project_dir =  os.path.dirname(os.path.dirname((os.path.abspath(__file__)))) 
tools_dir = os.path.join(project_dir, 'tools') 
 
if len(sys.argv) != 3: 
    logger.error("invalid arges, need cmd and interval")
    exit(1)

cmd = sys.argv[1]
interval = float(sys.argv[2])

logger.info("cmd :%s, interval:%s" % (cmd, interval))

while 1: 
    ret = os.popen(cmd).read()
    logger.info("cmd :%s, res:%s" % (cmd, ret))
    time.sleep(interval)