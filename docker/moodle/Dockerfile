# syntax=docker/dockerfile:1
# Image unique, deux cibles :
#   php : PHP-FPM + code Moodle + plugins COUSP (sert aussi au cron)
#   web : Nginx avec une copie du même code pour les fichiers statiques

ARG PHP_VERSION=8.3

FROM php:${PHP_VERSION}-fpm-bookworm AS php

ARG MOODLE_BRANCH=MOODLE_405_STABLE
ARG MOODLE_LANG_VERSION=4.5

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git curl unzip ghostscript locales \
        libpq-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        libicu-dev libxml2-dev libsodium-dev \
    && sed -i 's/^# *\(fr_FR.UTF-8\)/\1/; s/^# *\(en_US.UTF-8\)/\1/; s/^# *\(en_AU.UTF-8\)/\1/' /etc/locale.gen \
    && locale-gen \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pgsql pdo_pgsql zip gd intl soap exif opcache sodium \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY docker/moodle/php.ini /usr/local/etc/php/conf.d/zz-moodle.ini

RUN git clone --depth 1 --branch "${MOODLE_BRANCH}" https://github.com/moodle/moodle.git /var/www/moodle \
    && rm -rf /var/www/moodle/.git

# Paquet de langue français (l'anglais est fourni avec Moodle).
RUN mkdir -p /var/www/langpacks \
    && curl -fsSL -o /tmp/fr.zip "https://download.moodle.org/download.php/direct/langpack/${MOODLE_LANG_VERSION}/fr.zip" \
    && unzip -q /tmp/fr.zip -d /var/www/langpacks \
    && rm /tmp/fr.zip

COPY docker/moodle/config.php /var/www/moodle/config.php
COPY moodle-plugins/local/ecousp /var/www/moodle/local/ecousp
COPY moodle-plugins/theme/ecousp /var/www/moodle/theme/ecousp
COPY moodle-plugins/payment/gateway/ecousp /var/www/moodle/payment/gateway/ecousp

RUN mkdir -p /var/www/moodledata \
    && chown -R www-data:www-data /var/www/moodledata

WORKDIR /var/www/moodle

FROM nginx:1.27-bookworm AS web
# Nginx sert les fichiers de moodledata (X-Accel-Redirect) : ses processus
# doivent tourner sous www-data, propriétaire de moodledata (droits 2770), sinon
# images de cours, logo et icônes renvoient 403.
RUN sed -i 's/^user[[:space:]].*;/user www-data;/' /etc/nginx/nginx.conf \
 && grep -q '^user www-data;' /etc/nginx/nginx.conf
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=php /var/www/moodle /var/www/moodle
