FROM php:8.4-apache
RUN docker-php-ext-install pdo_mysql && a2enmod rewrite
WORKDIR /var/www/nexora
COPY app app
COPY bootstrap bootstrap
COPY database database
COPY routes routes
COPY scripts scripts
COPY public public
COPY deployment/docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN mkdir -p storage/uploads storage/logs && chown -R www-data:www-data storage
RUN printf 'upload_max_filesize=5M\npost_max_size=7M\ndisplay_errors=Off\n' > /usr/local/etc/php/conf.d/nexora.ini
