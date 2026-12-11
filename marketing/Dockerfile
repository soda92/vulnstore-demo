FROM php:7.4-apache-bullseye

COPY src/ /var/www/html/
COPY flag_rce1.txt /flag_rce1.txt

RUN chown -R www-data:www-data /var/www/html \
 && chmod -R 777 /var/www/html/data

EXPOSE 80
