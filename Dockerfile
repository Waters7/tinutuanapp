FROM dunglas/frankenphp:1-php8.4-bookworm AS dasar
# Dua proses saja supaya kompilasi tidak menghabiskan memori server yang dipakai bersama situs lain.
RUN IPE_PROCESSOR_COUNT=2 install-php-extensions pdo_mysql gd intl zip exif bcmath pcntl opcache \
    && apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
# Klien bawaan Debian adalah MariaDB dan tidak mengenal opsi yang dipakai tinutuan:cadangkan.
COPY --from=mysql:8.4 /usr/bin/mysqldump /usr/local/bin/mysqldump
RUN mysqldump --version
COPY docker/php.ini $PHP_INI_DIR/conf.d/zz-tinutuan.ini
WORKDIR /app

FROM node:22-alpine AS aset
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY vite.config.js ./
COPY resources resources
RUN npm run build

FROM dasar AS kode
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-scripts --no-autoloader --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-interaction && composer check-platform-reqs --no-dev

FROM dasar
COPY --from=kode /app /app
COPY --from=aset /app/public/build /app/public/build
COPY docker/Caddyfile /etc/tinutuan/Caddyfile
COPY --chmod=755 docker/mulai.sh /usr/local/bin/mulai
# Port 8080 tidak memerlukan hak khusus, jadi aplikasi berjalan tanpa root.
RUN setcap -r /usr/local/bin/frankenphp; \
    mkdir -p /data/caddy /config/caddy \
    && chown -R www-data:www-data /data /config /app/storage /app/bootstrap/cache
USER www-data
EXPOSE 8080
ENTRYPOINT ["mulai"]
CMD ["frankenphp", "run", "--config", "/etc/tinutuan/Caddyfile"]
