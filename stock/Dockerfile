FROM php:7.4-apache-bullseye

COPY src/ /var/www/html/
COPY flag_xxe.txt /flag_xxe.txt

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
