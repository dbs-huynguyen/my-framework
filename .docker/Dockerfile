FROM php:8.3.9-apache

ENV UID=1000

ARG WORKING_DIR=/var/www/html

WORKDIR ${WORKING_DIR}

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Bật module rewrite của Apache
RUN a2enmod rewrite

# Sửa cấu hình Apache để cho phép file .htaccess hoạt động (AllowOverride All)
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

RUN docker-php-ext-install pdo pdo_mysql

RUN pecl install xdebug && docker-php-ext-enable xdebug

RUN adduser --uid ${UID} --disabled-password --gecos "" ipadso && \
    usermod -a -G ipadso ipadso && \
    chown -R ipadso:ipadso ${WORKING_DIR}

# Đổi user chạy Apache từ www-data sang ipadso
RUN sed -i 's/APACHE_RUN_USER=www-data/APACHE_RUN_USER=ipadso/g' /etc/apache2/envvars && \
    sed -i 's/APACHE_RUN_GROUP=www-data/APACHE_RUN_GROUP=ipadso/g' /etc/apache2/envvars

# Đặt user mặc định khi container chạy
USER ipadso
