# video-hls 的 PHP 镜像（php-fpm + ffmpeg），web 和 worker 共用
#
# 构建（在仓库根目录）：docker build -f docker/php/Dockerfile -t video-hls-php .
# 验证：docker run --rm video-hls-php php -m

# PHP 只能用 7.4：依赖要求 >= 7.4（vendor/composer/platform_check.php），web3.php 又不支持 8
FROM php:7.4.33-fpm-bullseye

# 系统依赖：ffmpeg 用于转码，其余是编译 gd 需要的库
# update、install、清理索引写在同一个 RUN 里，清理才能真正减小镜像
# bullseye 已停止维护，软件包移到了 archive.debian.org，要先换源（bullseye-updates 已不存在，删掉）
RUN sed -i 's|deb.debian.org|archive.debian.org|g; s|security.debian.org|archive.debian.org|g; /bullseye-updates/d' /etc/apt/sources.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends \
        ffmpeg \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
    && rm -rf /var/lib/apt/lists/*

# PHP 扩展（curl、mbstring、openssl 等官方镜像已内置）
# redis 不是核心扩展，用 pecl 安装并固定版本
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) pdo_mysql gd bcmath opcache \
    && pecl install redis-5.3.7 \
    && docker-php-ext-enable redis \
    && rm -rf /tmp/pear

# 启用生产环境的 php.ini 模板，再用自己的配置覆盖（上传大小、php-fpm 保留环境变量）
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY docker/php/php-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf

# 代码放最后拷贝，改代码时前面的层可以直接用缓存
# vendor/ 已提交且有本地修改，不执行 composer install
WORKDIR /var/www/html
COPY --chown=www-data:www-data root/ ./

# 容器专用配置：地址、密码从环境变量读取，镜像里不含任何密码
COPY docker/php/config/ config/

# 运行时要写入的目录（仓库里被 gitignore 了）
RUN mkdir -p runtime public/upload public/first_frame \
    && chown -R www-data:www-data runtime public/upload public/first_frame

EXPOSE 9000
CMD ["php-fpm"]
