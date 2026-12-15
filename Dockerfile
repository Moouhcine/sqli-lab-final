FROM php:8.4.28-apache

RUN echo 'ServerName localhost' >> /etc/apache2/apache2.conf
RUN docker-php-ext-install pdo_mysql
RUN mkdir -p /var/lib/sqli-lab-control && chown www-data:www-data /var/lib/sqli-lab-control

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && a2enmod rewrite

WORKDIR /var/www/html

COPY . /var/www/html

EXPOSE 80
