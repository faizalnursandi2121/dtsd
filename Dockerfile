# syntax=docker/dockerfile:1
# Runtime dan build dependensi menggunakan versi PHP dan ekstensi yang sama.
FROM php:8.4-fpm-alpine AS base
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN chmod +x /usr/local/bin/install-php-extensions \
 && install-php-extensions pdo_mysql gd zip intl bcmath exif opcache \
 && apk add --no-cache tzdata \
 && rm -f /usr/local/bin/install-php-extensions

FROM base AS build
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_NO_INTERACTION=1
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist \
 && composer check-platform-reqs --no-dev

COPY artisan ./
COPY app/ app/
COPY bootstrap/ bootstrap/
COPY config/ config/
COPY database/ database/
COPY lang/ lang/
COPY public/ public/
COPY resources/ resources/
COPY routes/ routes/

# Alpine.js disertakan saat build agar tidak diambil saat aplikasi berjalan.
RUN rm -f database/seeders/AssetSeeder.php database/seeders/EmployeeSeeder.php database/seeders/UserSeeder.php \
          database/seeders/WorkInstructionSeeder.php database/seeders/RegionSeeder.php \
 && printf '%s\n' '<?php' 'namespace Database\Seeders;' 'use Illuminate\Database\Seeder;' 'class DatabaseSeeder extends Seeder { public function run(): void { $this->call(ProductionSeeder::class); } }' > database/seeders/DatabaseSeeder.php \
 && curl -fsSL -o public/js/alpine.min.js https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js \
 && test "$(wc -c < public/js/alpine.min.js)" -gt 20000 \
 && composer dump-autoload --classmap-authoritative --no-dev --no-scripts

FROM base AS app
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint
WORKDIR /var/www/html
COPY --from=build --chown=www-data:www-data /app/ /var/www/html/
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache \
 && php artisan package:discover --ansi
ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

FROM nginx:1.27-alpine AS web
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
