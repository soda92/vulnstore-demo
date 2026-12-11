FROM php:7.4-apache-bullseye

# mysqli compiles against the bundled mysqlnd; no apt/network needed.
RUN docker-php-ext-install mysqli

COPY src/ /var/www/html/
COPY prince /usr/local/bin/prince

COPY flag_lfi.txt /flag_lfi.txt
COPY flag_rce2.txt /flag_rce2.txt
COPY flag_xxe_blind.txt /flag_xxe_blind.txt

RUN chmod +x /usr/local/bin/prince \
 && mkdir -p /var/www/html/uploads \
 && chown -R www-data:www-data /var/www/html \
 && chmod 777 /var/www/html/uploads

EXPOSE 80
