# Imagen de la API (Laravel 12, PHP 8.2) — ADR-005.
# Etapa 1: dependencias de Composer sin las de desarrollo.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative --no-scripts

# Etapa 2: Apache + PHP con solo las extensiones necesarias.
FROM php:8.6-apache
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev libzip-dev \
 && docker-php-ext-install pdo_pgsql zip opcache \
 && apt-get purge -y --auto-remove \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod rewrite headers \
 && sed -ri 's#/var/www/html#/var/www/html/public#g' /etc/apache2/sites-available/000-default.conf \
 && sed -ri 's#^ServerTokens .*#ServerTokens Prod#; s#^ServerSignature .*#ServerSignature Off#' /etc/apache2/conf-available/security.conf \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'expose_php=Off\nupload_max_filesize=12M\npost_max_size=14M\n' > "$PHP_INI_DIR/conf.d/zz-app.ini"

WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint \
 && rm -f .env database/database.sqlite \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/private/documentos \
 && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80
HEALTHCHECK --interval=15s --timeout=5s --retries=10 CMD curl -fsS http://localhost/up || exit 1
ENTRYPOINT ["entrypoint"]
CMD ["apache2-foreground"]
