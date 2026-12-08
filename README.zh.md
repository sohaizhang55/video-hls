[English](README.md) | **中文**

# video-hls

短剧视频的 HLS（m3u8）转码后台：在后台上传剧集视频，自动排队转成 m3u8 + ts 分片并回写到剧集，供 App / H5 播放器直接拉流。

从我参与开发的一个短剧平台中抽取出视频转码这条链路，去掉了无关业务，保留了真实的工程实现。

基于 ThinkPHP 5.1 + ThinkAdmin 5，转码用 ffmpeg，可选阿里云 MTS。

## 功能

- **短剧与剧集管理**：短剧（多语言分类、地区、标签、剧情介绍）→ 剧集（排序、原始视频地址、转码后的 m3u8 地址）
- **自动转码**：新增剧集或修改视频地址时自动建转码任务，后台进程按状态机逐步推进
- **两种转码模式**，后台「转码设置」切换：
  - 本地转码：服务器上用 ffmpeg 切片，再按「文件存储引擎」配置存到本地 / 阿里云 OSS / 七牛；可选**多码率自适应**（档位可配，如 480 / 720 / 1080）
  - 阿里云 MTS：上传原片到 OSS，提交 MTS 作业，轮询作业状态
- **首帧截图**：转码完成后截取第一帧作为封面
- **失败可重试**：失败原因写进任务表，后台一键重置重跑
- **空间回收**：转码完成后清理本机的原始视频与临时切片
- **后台基础能力**（ThinkAdmin）：管理员 / 角色权限、菜单、操作日志、谷歌两步验证、可选 IP 白名单、同账号单点登录

## 转码流程

`task_m3u8.status` 状态机，由 `php think TaskM3u8` 每 10 秒执行一轮（`root/extend/command/TaskM3u8.php`）：

```
                         ┌── 本地模式 ──► 2 转码中 ──► 3 转码完成 ──► 4 上传中 ──┐
 新增/修改剧集 ──► 1 待转码 ┤                                                      ├──► 5 待回写 ──► 6 完成
                         └── MTS 模式 ──► 7 云端转码中（轮询作业状态）────────────┘        │
                                                                                       └─► 清理原片与临时切片
 任一步失败 ──► -1 转码失败 / -2 上传失败（原因写进 remark，可在后台重置为 1 重跑）
```

每一轮依次执行：

1. `convert_mp4()`：取一条「待转码」任务，本地模式调用 ffmpeg 切片，MTS 模式上传原片并提交作业
2. `upload()`：把本地切好的 m3u8 与 ts 分片传到存储；**分片先传、播放列表地址最后落库**，状态到 5 时播放列表引用的分片一定都在
3. `aliyun_check_job()`：轮询 MTS 作业，成功后拼出 m3u8 地址（支持自定义 CDN 域名）
4. `update()`：回写 `video.m3u8_url`、截首帧、累加短剧的已转码集数
5. `delete_ori_path()`：清理本机原始视频；本地模式再清理已上传的临时切片

### ffmpeg 调用

`convert_mp42hls()`（`root/application/common.php`）：

```
ffmpeg -y -i <输入> -c:a aac -c:v libx264 -hls_time 10 -hls_list_size 0 \
       -hls_segment_filename <目录>/<名字>_%03d.ts <目录>/<名字>.m3u8
```

- 每片约 10 秒，`hls_list_size 0` 保留全部分片（点播）
- 所有路径都经 `shell_arg()` 转义后再拼进命令：Linux 用 `escapeshellarg`；Windows 的 `escapeshellarg` 会把 `%` 换成空格、破坏 `%03d` 分片模板，所以单独处理
- 可选 AES-128 加密（`-hls_key_info_file`），密钥由 `gen_openssl()` 生成

### 多码率

码率档位按**任务**记录（`task_m3u8.abr_levels`，如 `480,720,1080`，空 = 单码率）：
建任务时取「转码设置 → 新任务默认码率档位」，之后改默认值不影响已排队的任务；
失败任务在任务列表「重置」时可以另填档位（原片已被清理的任务不能重置）。
填写的档位在保存时就校验（`parse_abr_levels()`），不支持的值直接报错。

有档位的任务改用 `convert_mp42hls_abr()`，一次转出多个清晰度和一个主播放列表：

```
<名字>.m3u8                 主播放列表，回写到剧集的地址（和单码率时一样）
<名字>_720p.m3u8            各清晰度的播放列表
<名字>_720p_000.ts          各清晰度的分片
```

- 档位按**短边**划分，竖屏短剧也适用。可选档位和码率见 `hls_abr_bitrates()`：

  | 短边 | 360 | 480 | 540 | 720 | 1080 | 1440 | 2160 |
  |---|---|---|---|---|---|---|---|
  | 码率（kbps） | 800 | 1200 | 2000 | 2800 | 5000 | 8000 | 14000 |

- **不放大**：先用 `probe_video()`（ffprobe）读原片尺寸，高于原片的档位跳过（原片 720p、档位 `480,720,1080` 时只出 480p、720p）；
  所有档位都高于原片时按原尺寸只出一档。带旋转信息的手机视频按转正后的尺寸算
- 各档每 10 秒强制关键帧（`-force_key_frames`），分片边界对齐，播放器切换清晰度时不卡顿
- 没有音轨的视频只输出视频流
- 所有产物沿用 `<名字>_` 前缀放在同一目录，上传、清理逻辑对单 / 多码率通用（`TaskM3u8::is_task_output()`）
- 只对本地转码生效，MTS 模式仍是单码率

## 目录结构

```
root/                         ThinkPHP 应用
├── application/admin/        后台（ThinkAdmin）
│   ├── controller/Video.php  短剧、剧集、分类、地区、转码任务、转码设置
│   └── view/video/           对应页面
├── application/common.php    公共函数（ffmpeg 调用、首帧截图等）
├── extend/command/TaskM3u8.php  转码任务状态机
├── config/*.sample.php       配置样例
├── thinkphp/  vendor/        框架与依赖（随仓库提交，含少量本地修改，见下文）
sql/init.sql                  建表 + 初始数据
tools/                        常驻任务守护脚本（Python）
deploy/                       nginx / crontab / logrotate 样例
```

## 环境要求

- PHP 7.2 / 7.3（ThinkPHP 5.1），扩展：pdo_mysql、redis、gd、curl、openssl、mbstring、fileinfo
- MySQL 5.7
- Redis（后台 session 存在 Redis）
- ffmpeg（本地转码模式）
- Python（守护脚本，2.7 / 3.x 均可）
- nginx + php-fpm

## 安装

```bash
# 1. 配置文件
cd root/config
cp app.sample.php app.php
cp database.sample.php database.php   # 填数据库连接
cp log.sample.php log.php
cp key.sample.php key.php             # new_key 改成随机字符串，之后不要再改
cp ../public/.user.sample.ini ../public/.user.ini   # 可选：open_basedir

# 2. 数据库
mysql -u<user> -p -e "CREATE DATABASE video_hls DEFAULT CHARSET utf8mb4;"
mysql -u<user> -p video_hls < sql/init.sql
# 已有的库升级：按文件名顺序执行 sql/upgrade/ 下还没执行过的脚本

# 3. 守护脚本
cp tools/conf.sample.py tools/conf.py  # php_bin 改成实际的 PHP 路径
mkdir -p logs/tools
```

4. nginx：参考 `deploy/nginx.conf.sample` 与 `deploy/nginx.site.common`，把 `/path/to/video-hls` 换成实际路径
5. crontab：参考 `deploy/crontab.sample`，每分钟检查一次常驻任务（`xtask:start`、`TaskM3u8`），不在就拉起
6. 打开 `http://<服务器>:8080/admin`，用 `admin / admin` 登录，**先改密码**
7. 「短剧管理 → 转码设置」选择转码模式；需要上传到云端时，在「系统管理 → 平台信息配置 → 文件存储引擎」里配置 OSS / 七牛

### 本地快速体验

```bash
cd root
php -S 127.0.0.1:8080 -t public public/router.php   # 端口要和 app.php 的 admin_port 一致
php think TaskM3u8                                  # 手动跑一轮转码（需要 ffmpeg 在 PATH 里）
```

存储引擎保持默认的「本地」时，转码产物存到 `root/public/upload/m3u8/`，不需要任何云服务。

## 配置说明

`root/config/app.php`：

| 配置 | 说明 |
|------|------|
| `admin_port` / `admin_https_port` | 后台只允许从这两个端口访问，其他端口返回 404；设为 `0` 不限制 |
| `admin_ip_whitelist` | 打开后，后台请求必须来自 `admin_white_ip` 表里的 IP（按前缀匹配，`1.2.3` 匹配 `1.2.3.x`） |

后台「转码设置」：

| 配置 | 说明 |
|------|------|
| `task_m3u8_mode` | `1` 本地 ffmpeg，`2` 阿里云 MTS（切换到 2 前要先填全 MTS 配置） |
| `task_m3u8_abr_levels` | 新任务的默认码率档位，如 `480,720,1080`，留空为单码率。建任务时记到 `task_m3u8.abr_levels`，修改后只影响之后新建的任务 |
| `aliyun_mts_*` | MTS 的区域、AccessKey、OSS bucket、模板组、管道 |
| `aliyun_mts_custom_cdn_domain` | 可选，m3u8 地址用自定义 CDN 域名代替 OSS 默认域名 |

## 说明

- `thinkphp/` 与 `vendor/` 随仓库提交，因为其中有本地修改：日志加了调用位置前缀（`thinkphp/library/think/Log.php` 调用 `common.php` 的 `trace_log()`），后台分页增加了「5 条」与「全部」选项（`vendor/zoujingli/think-library/src/helper/PageHelper.php`）。不要直接 `composer update` 覆盖
- 登录页的验证码输入框沿用了原项目的写法，默认带出了验证码，正式使用时建议去掉 `root/application/admin/view/login/index.html` 里 `verify` 的 `value`

## 版权声明

本仓库仅作个人作品展示，本人编写的代码保留所有权利（All Rights Reserved），未经许可不得复制、修改、分发或用于商业用途。

所使用的 ThinkPHP（Apache 2.0）、ThinkAdmin（MIT，见 `root/LICENSE`）及 `vendor/` 中的第三方库，遵循各自的开源许可。
