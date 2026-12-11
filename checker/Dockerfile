FROM php:7.4-apache-bullseye

COPY src/ /var/www/html/

RUN mkdir -p /var/www/html/data \
 && chown -R www-data:www-data /var/www/html

EXPOSE 8086
