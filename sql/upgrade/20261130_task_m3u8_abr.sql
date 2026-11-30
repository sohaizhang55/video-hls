-- 多码率档位按任务记录：已经用旧版 init.sql 建过库的，执行一次这个脚本
-- 用法：mysql -u<user> -p <db> < sql/upgrade/20261130_task_m3u8_abr.sql
-- 新建的库不用执行，init.sql 里已经包含

ALTER TABLE `task_m3u8`
  ADD COLUMN `abr_levels` varchar(64) NOT NULL DEFAULT '' COMMENT '多码率档位，按短边，如 480,720,1080；空 = 单码率（只对本地转码生效，建任务时取后台默认值）' AFTER `mode`;

-- 后台「转码设置」里新任务的默认档位，空 = 单码率
INSERT INTO `system_config` (`name`, `value`)
SELECT 'task_m3u8_abr_levels', '' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `system_config` WHERE `name` = 'task_m3u8_abr_levels');
