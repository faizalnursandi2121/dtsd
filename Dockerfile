# syntax=docker/dockerfile:1
# Data Teknis Service Delivery - image produksi (PHP 8.3-FPM, tanpa paket dev dan tanpa data contoh).

############ Tahap 1: susun proyek Laravel + dependensi produksi ############
FROM composer:2 AS build
WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_NO_INTERACTION=1
RUN composer create-project laravel/laravel . --prefer-dist --no-dev --no-scripts \
 && composer require maatwebsite/excel barryvdh/laravel-dompdf --update-no-dev --no-scripts --ignore-platform-reqs -W

# Hanya kode aplikasi (tanpa vendor, .env, storage, zip, panduan, alat build)
COPY bootstrap/ bootstrap/
COPY routes/    routes/
COPY app/       app/
COPY database/  database/
COPY resources/ resources/
COPY lang/      lang/
COPY public/    public/

# Alpine.js lokal (satu kali saat build, setelah itu aplikasi tidak butuh internet)
RUN curl -fsSL -o public/js/alpine.min.js https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js \
 && test "$(wc -c < public/js/alpine.min.js)" -gt 20000

# Buang yang tidak diperlukan: data contoh, tes, bawaan skeleton, berkas dev
RUN rm -f database/seeders/AssetSeeder.php database/seeders/EmployeeSeeder.php database/seeders/UserSeeder.php \
          database/seeders/WorkInstructionSeeder.php database/seeders/RegionSeeder.php database/database.sqlite \
 && rm -rf tests .github .editorconfig .gitattributes .gitignore README.md phpunit.xml package.json vite.config.js \
           resources/js resources/css resources/views/welcome.blade.php \
 && printf '<?php\n\nnamespace Database\\Seeders;\n\nuse Illuminate\\Database\\Seeder;\n\nclass DatabaseSeeder extends Seeder\n{\n    public function run(): void\n    {\n        $this->call(ProductionSeeder::class);\n    }\n}\n' > database/seeders/DatabaseSeeder.php \
 && composer dump-autoload --classmap-authoritative --no-dev --no-scripts

############ Tahap 2: image aplikasi (php-fpm) ############
FROM php:8.4-fpm-alpine AS app
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN chmod +x /usr/local/bin/install-php-extensions \
 && install-php-extensions pdo_mysql gd zip intl bcmath exif opcache \
 && apk add --no-cache tzdata \
 && rm -f /usr/local/bin/install-php-extensions

COPY docker/php.ini       /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

WORKDIR /var/www/html
COPY --from=build --chown=www-data:www-data /app/ /var/www/html/
RUN php artisan package:discover --ansi \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

############ Tahap 3: web server (nginx) hanya membawa folder public ############
FROM nginx:1.27-alpine AS web
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
