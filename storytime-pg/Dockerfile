FROM php:8.3-apache
RUN apt-get update && apt-get install -y libpq-dev && docker-php-ext-install pdo_pgsql && rm -rf /var/lib/apt/lists/*
RUN { echo 'expose_php=0'; echo 'display_errors=0'; echo 'log_errors=1'; } > /usr/local/etc/php/conf.d/prod.ini
