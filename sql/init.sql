-- video-hls 建库脚本：表结构 + 必要的初始数据
-- 用法：mysql -u<user> -p <db> < sql/init.sql
-- 默认后台账号 admin / admin，首次登录后请立刻修改密码

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------
-- ThinkAdmin 系统表
-- ----------------------------------------------------------------------

DROP TABLE IF EXISTS `system_auth`;
CREATE TABLE `system_auth` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(20) DEFAULT NULL COMMENT '权限名称',
  `status` tinyint(1) unsigned DEFAULT '1' COMMENT '权限状态',
  `sort` int(10) unsigned DEFAULT '0' COMMENT '排序权重',
  `desc` varchar(255) DEFAULT '' COMMENT '备注说明',
  `create_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `index_system_auth_status` (`status`),
  KEY `index_system_auth_title` (`title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统-权限';

DROP TABLE IF EXISTS `system_auth_node`;
CREATE TABLE `system_auth_node` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `auth` int(10) unsigned DEFAULT NULL COMMENT '角色',
  `node` varchar(200) DEFAULT NULL COMMENT '节点',
  PRIMARY KEY (`id`),
  KEY `index_system_auth_auth` (`auth`),
  KEY `index_system_auth_node` (`node`(191))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统-权限-授权';

DROP TABLE IF EXISTS `system_config`;
CREATE TABLE `system_config` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT '' COMMENT '配置名',
  `value` text COMMENT '配置值',
  PRIMARY KEY (`id`),
  UNIQUE KEY `index_system_config_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统-配置';

DROP TABLE IF EXISTS `system_data`;
CREATE TABLE `system_data` (
  `id` bigint(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL COMMENT '配置名',
  `value` longtext COMMENT '配置值',
  PRIMARY KEY (`id`),
  KEY `index_system_data_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统-数据';

DROP TABLE IF EXISTS `system_log`;
CREATE TABLE `system_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `node` varchar(200) NOT NULL DEFAULT '' COMMENT '当前操作节点',
  `geoip` varchar(15) NOT NULL DEFAULT '' COMMENT '操作者IP地址',
  `action` varchar(200) NOT NULL DEFAULT '' COMMENT '操作行为名称',
  `content` varchar(1024) NOT NULL DEFAULT '' COMMENT '操作内容描述',
  `username` varchar(50) NOT NULL DEFAULT '' COMMENT '操作人用户名',
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统-日志';

DROP TABLE IF EXISTS `system_menu`;
CREATE TABLE `system_menu` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pid` int(10) unsigned DEFAULT '0' COMMENT '父ID',
  `title` varchar(100) DEFAULT '' COMMENT '名称',
  `node` varchar(200) DEFAULT '' COMMENT '节点代码',
  `icon` varchar(100) DEFAULT '' COMMENT '菜单图标',
  `url` varchar(400) DEFAULT '' COMMENT '链接',
  `params` varchar(500) DEFAULT '' COMMENT '链接参数',
  `target` varchar(20) DEFAULT '_self' COMMENT '打开方式',
  `sort` int(11) unsigned DEFAULT '0' COMMENT '菜单排序',
  `status` tinyint(1) unsigned DEFAULT '1' COMMENT '状态(0:禁用,1:启用)',
  `create_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `index_system_menu_node` (`node`(191)),
  KEY `index_system_menu_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统-菜单';

DROP TABLE IF EXISTS `system_queue`;
CREATE TABLE `system_queue` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(50) NOT NULL DEFAULT '' COMMENT '任务名称',
  `data` longtext NOT NULL COMMENT '执行参数',
  `status` tinyint(1) unsigned DEFAULT '1' COMMENT '任务状态(1新任务,2处理中,3成功,4失败)',
  `preload` varchar(500) DEFAULT '' COMMENT '执行内容',
  `time` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '执行时间',
  `double` tinyint(1) DEFAULT '1' COMMENT '单例模式',
  `desc` varchar(500) DEFAULT '' COMMENT '状态描述',
  `start_at` varchar(20) DEFAULT '' COMMENT '开始时间',
  `end_at` varchar(20) DEFAULT '' COMMENT '结束时间',
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `index_system_queue_double` (`double`),
  KEY `index_system_queue_time` (`time`),
  KEY `index_system_queue_title` (`title`),
  KEY `index_system_queue_create_at` (`create_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统-任务';

DROP TABLE IF EXISTS `system_user`;
CREATE TABLE `system_user` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) DEFAULT '' COMMENT '用户账号',
  `password` varchar(32) DEFAULT '' COMMENT '用户密码 md5',
  `qq` varchar(16) DEFAULT '' COMMENT '联系QQ',
  `mail` varchar(32) DEFAULT '' COMMENT '联系邮箱',
  `phone` varchar(16) DEFAULT '' COMMENT '联系手机',
  `login_at` datetime DEFAULT NULL COMMENT '登录时间',
  `login_ip` varchar(255) DEFAULT '' COMMENT '登录IP',
  `login_num` int(10) unsigned DEFAULT '0' COMMENT '登录次数',
  `authorize` varchar(255) DEFAULT '' COMMENT '权限授权',
  `tags` varchar(255) DEFAULT '' COMMENT '用户标签',
  `desc` varchar(255) DEFAULT '' COMMENT '备注说明',
  `status` tinyint(1) unsigned DEFAULT '1' COMMENT '状态(0禁用,1启用)',
  `is_deleted` tinyint(1) unsigned DEFAULT '0' COMMENT '删除(1删除,0未删)',
  `create_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `google_secret` varchar(2047) NOT NULL DEFAULT '' COMMENT '谷歌验证码密钥（加密存储，见 config/key.php）',
  `token` varchar(255) NOT NULL DEFAULT '' COMMENT '登录 token，同一账号只允许一处登录',
  PRIMARY KEY (`id`),
  UNIQUE KEY `index_system_user_username` (`username`),
  KEY `index_system_user_status` (`status`),
  KEY `index_system_user_deleted` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统-用户';

DROP TABLE IF EXISTS `admin_white_ip`;
CREATE TABLE `admin_white_ip` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ip` varchar(255) NOT NULL COMMENT 'ip，可写前缀，如 1.2.3 匹配 1.2.3.x',
  `addtime` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '添加时间',
  `admin` varchar(255) NOT NULL DEFAULT '' COMMENT '添加者',
  PRIMARY KEY (`id`),
  UNIQUE KEY `ip` (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='后台 IP 白名单（config/app.php 的 admin_ip_whitelist 打开时生效）';

DROP TABLE IF EXISTS `lang_conf`;
CREATE TABLE `lang_conf` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name_s` text COMMENT '名字',
  `value` varchar(10) DEFAULT NULL COMMENT '语言代码，如 zh_CN、en_US，创建后不可更改',
  `is_show` tinyint(1) DEFAULT '1' COMMENT '是否显示',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_value` (`value`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='多语言配置（分类、地区名称按语言分别填写）';

-- ----------------------------------------------------------------------
-- 短剧与转码
-- ----------------------------------------------------------------------

DROP TABLE IF EXISTS `videolist`;
CREATE TABLE `videolist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL COMMENT '剧名',
  `img` varchar(255) DEFAULT NULL COMMENT '封面',
  `lx` int(1) NOT NULL DEFAULT '1' COMMENT '类型 1:视频 2:音频 3:文章',
  `type` varchar(50) DEFAULT NULL COMMENT '分类 id 列表（tag_encode），对应 video_category.id',
  `adddd` varchar(50) DEFAULT NULL COMMENT '地区 id 列表（tag_encode），对应 video_adddd.id',
  `yearq` varchar(50) DEFAULT NULL COMMENT '年份',
  `text` text COMMENT '标签',
  `story` text COMMENT '剧情介绍',
  `info` text COMMENT '详情',
  `ishot` int(1) NOT NULL DEFAULT '1' COMMENT '是否热门',
  `status` int(2) NOT NULL DEFAULT '1' COMMENT '1:显示 2:隐藏',
  `lang` char(10) DEFAULT NULL COMMENT '语言，对应 lang_conf.value',
  `sum` int(11) NOT NULL DEFAULT '1' COMMENT '共多少集',
  `follow_adjust` int(10) DEFAULT '0' COMMENT '收藏数（运营调整）',
  `m3u8_cnt` int(5) NOT NULL DEFAULT '0' COMMENT '已转码完成的剧集数',
  `createtime` int(11) DEFAULT NULL,
  `updatetime` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ishot` (`ishot`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='短剧';

DROP TABLE IF EXISTS `video`;
CREATE TABLE `video` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pid` int(11) DEFAULT NULL COMMENT '所属短剧 videolist.id',
  `name` varchar(50) DEFAULT NULL COMMENT '剧集名',
  `img` varchar(255) DEFAULT NULL COMMENT '封面',
  `videourl` varchar(255) DEFAULT NULL COMMENT '原始视频地址（上传的 mp4，本地路径或 URL）',
  `m3u8_url` text COMMENT '转码后的 m3u8 地址',
  `m3u8_url_first_frame` text COMMENT '首帧截图',
  `info` text COMMENT '内容',
  `weigh` int(11) NOT NULL DEFAULT '1' COMMENT '排序权重',
  `status` varchar(30) DEFAULT NULL,
  `lang` char(10) DEFAULT NULL COMMENT '语言，对应 lang_conf.value',
  `addtime` int(11) DEFAULT NULL,
  `updatetime` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pid` (`pid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='剧集';

DROP TABLE IF EXISTS `video_category`;
CREATE TABLE `video_category` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL COMMENT '名称，按语言存 JSON',
  `pid` int(11) DEFAULT '0',
  `status` int(2) NOT NULL DEFAULT '1' COMMENT '1:显示 2:隐藏',
  `sort` int(11) NOT NULL DEFAULT '1' COMMENT '排序权重',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='短剧分类';

DROP TABLE IF EXISTS `video_adddd`;
CREATE TABLE `video_adddd` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL COMMENT '名称，按语言存 JSON',
  `status` int(2) NOT NULL DEFAULT '1' COMMENT '1:显示 2:隐藏',
  `sort` int(11) NOT NULL DEFAULT '1' COMMENT '排序权重',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='短剧地区';

DROP TABLE IF EXISTS `task_m3u8`;
CREATE TABLE `task_m3u8` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type` tinyint(4) NOT NULL DEFAULT '0' COMMENT '来源类型 1:剧集',
  `oid` int(10) NOT NULL DEFAULT '0' COMMENT '来源 id（type=1 时为 video.id）',
  `mode` int(2) NOT NULL DEFAULT '1' COMMENT '1:本地 ffmpeg 转码 2:阿里云 MTS 转码',
  `abr_levels` varchar(64) NOT NULL DEFAULT '' COMMENT '多码率档位，按短边，如 480,720,1080；空 = 单码率（只对本地转码生效，建任务时取后台默认值）',
  `status` int(10) NOT NULL DEFAULT '1' COMMENT '1:待转码 2:转码中 3:转码完成 4:上传中 5:完成待回写 6:回写完成 7:云端转码中 -1:转码失败 -2:上传失败',
  `ori_path` text COMMENT '原始视频路径',
  `temp_path` text COMMENT '本地转码产物（m3u8）路径',
  `path` text COMMENT '最终 m3u8 地址',
  `job_id` varchar(255) DEFAULT NULL COMMENT '阿里云 MTS 作业 id',
  `cost_time` int(10) NOT NULL DEFAULT '0' COMMENT '转码用时（秒）',
  `is_delete_ori_path` int(2) NOT NULL DEFAULT '1' COMMENT '原始文件 1:未清理 2:已清理',
  `remark` varchar(255) DEFAULT NULL COMMENT '失败原因',
  `addtime` int(11) NOT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='视频转码任务';

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------
-- 初始数据
-- ----------------------------------------------------------------------

-- 超级管理员 admin / admin（密码字段为 md5，id 10000 在代码里受保护不可删除）
INSERT INTO `system_user` (`id`, `username`, `password`, `status`, `is_deleted`) VALUES
(10000, 'admin', '21232f297a57a5a743894a0e4a801fc3', 1, 0);

INSERT INTO `system_config` (`name`, `value`) VALUES
('app_name', 'video-hls'),
('app_version', 'v1.0'),
('site_name', 'video-hls'),
('site_description', '短剧视频转 HLS（m3u8）管理后台'),
('site_copy', ''),
('site_icon', ''),
('miitbeian', ''),
('storage_type', 'local'),
('storage_local_exts', 'gif,jpeg,jpg,mp4,png'),
('storage_oss_bucket', ''),
('storage_oss_endpoint', ''),
('storage_oss_domain', ''),
('storage_oss_keyid', ''),
('storage_oss_secret', ''),
('storage_oss_is_https', 'https'),
('storage_qiniu_bucket', ''),
('storage_qiniu_domain', ''),
('storage_qiniu_access_key', ''),
('storage_qiniu_secret_key', ''),
('storage_qiniu_region', '华东'),
('storage_qiniu_is_https', 'https'),
('task_m3u8_mode', '1'),
('task_m3u8_abr_levels', ''),
('aliyun_mts_region_id', ''),
('aliyun_mts_access_key_id', ''),
('aliyun_mts_access_key_secret', ''),
('aliyun_mts_endpoint', ''),
('aliyun_mts_bucket', ''),
('aliyun_mts_template_group_id', ''),
('aliyun_mts_pipeline_id', ''),
('aliyun_mts_custom_cdn_domain', '');

INSERT INTO `lang_conf` (`id`, `name_s`, `value`, `is_show`) VALUES
(1, 'English', 'en_US', 1),
(2, '中文', 'zh_CN', 1),
(3, '繁体中文', 'zh_TW', 1);

INSERT INTO `video_category` (`id`, `name`, `pid`, `status`, `sort`) VALUES
(1, '{"en_US":"Romance","zh_CN":"爱情","zh_TW":"愛情"}', 0, 1, 50),
(2, '{"en_US":"Urban","zh_CN":"都市","zh_TW":"都市"}', 0, 1, 40),
(3, '{"en_US":"Costume","zh_CN":"古装","zh_TW":"古裝"}', 0, 1, 30),
(4, '{"en_US":"Suspense","zh_CN":"悬疑","zh_TW":"懸疑"}', 0, 1, 20),
(5, '{"en_US":"Comedy","zh_CN":"喜剧","zh_TW":"喜劇"}', 0, 1, 10);

INSERT INTO `video_adddd` (`id`, `name`, `status`, `sort`) VALUES
(1, '{"en_US":"Mainland","zh_CN":"内地","zh_TW":"內地"}', 1, 0),
(2, '{"en_US":"Europe & America","zh_CN":"欧美","zh_TW":"歐美"}', 1, 0),
(3, '{"en_US":"Japan / Korea","zh_CN":"日韩","zh_TW":"日韓"}', 1, 0),
(4, '{"en_US":"Taiwan / Hong Kong","zh_CN":"港台","zh_TW":"港台"}', 1, 0),
(5, '{"en_US":"Other","zh_CN":"其他","zh_TW":"其他"}', 1, 0);

INSERT INTO `system_menu` (`id`, `pid`, `title`, `icon`, `url`, `sort`, `status`) VALUES
(1,   0,   '后台首页',     'layui-icon layui-icon-home',        'admin/index/main',             500, 1),
(2,   0,   '系统管理',     'fa fa-gears',                       '#',                            0,   1),
(4,   2,   '系统配置',     '',                                  '#',                            20,  1),
(11,  4,   '平台信息配置', 'layui-icon layui-icon-set',         'admin/config/info',            4,   1),
(207, 4,   '语言',         'fa fa-font',                        'admin/langconf/list',          2,   1),
(3,   4,   '系统菜单管理', 'layui-icon layui-icon-layouts',     'admin/menu/index',             1,   1),
(100, 4,   '系统任务管理', 'layui-icon layui-icon-console',     'admin/queue/index',            0,   1),
(101, 4,   '系统操作日志', 'fa fa-folder-open-o',               'admin/oplog/index',            0,   1),
(12,  2,   '权限管理',     '',                                  '#',                            10,  1),
(5,   12,  '系统用户管理', 'layui-icon layui-icon-username',    'admin/user/index',             1,   1),
(7,   12,  '访问权限管理', 'layui-icon layui-icon-vercode',     'admin/auth/index',             2,   1),
(111, 0,   '应用管理',     'layui-icon layui-icon-website',     '#',                            100, 1),
(209, 111, '短剧管理',     'layui-icon layui-icon-camera-fill', '#',                            0,   1),
(210, 209, '短剧列表',     'layui-icon layui-icon-picture',     'admin/video/videolist',        20,  1),
(231, 209, '转码任务',     'layui-icon layui-icon-tabs',        'admin/video/task_m3u8',        15,  1),
(232, 209, '转码设置',     'layui-icon layui-icon-set-sm',      'admin/video/task_m3u8_config', 14,  1),
(233, 209, '短剧分类',     'layui-icon layui-icon-template-1',  'admin/video/video_category',   10,  1),
(234, 209, '短剧地区',     'layui-icon layui-icon-location',    'admin/video/video_adddd',      9,   1);
